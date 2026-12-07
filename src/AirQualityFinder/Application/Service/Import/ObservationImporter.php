<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service\Import;

use App\AirQualityFinder\Application\Contract\Adapter\FlusherInterface;
use App\AirQualityFinder\Application\Contract\Adapter\MeasurementRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Service\ObservationProviderInterface;
use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;
use App\AirQualityFinder\Application\DTO\Input\ObservationRetrievalCriteria;
use App\AirQualityFinder\Application\DTO\Payload\Observation;
use App\AirQualityFinder\Application\DTO\Result\ExistingPollutants;
use App\AirQualityFinder\Application\DTO\Result\ExistingSamplingPoints;
use App\AirQualityFinder\Application\DTO\Result\SamplingPointReferences;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Application\Exception\ObservationImportException;
use App\AirQualityFinder\Application\Utilities\Date;
use App\AirQualityFinder\Domain\DTO\ImportRunMetadata;
use App\AirQualityFinder\Domain\DTO\MeasurementMetadata;
use App\AirQualityFinder\Domain\Entity\ImportRun;
use App\AirQualityFinder\Domain\Entity\Measurement;
use App\AirQualityFinder\Domain\Entity\Pollutant;
use App\AirQualityFinder\Domain\Entity\SamplingPoint;
use App\AirQualityFinder\Domain\Enum\Derivation;
use App\AirQualityFinder\Domain\Exception\UnclassifiedMeasurementException;
use App\AirQualityFinder\Domain\Exception\UnsupportedMeasurementUnitException;
use App\AirQualityFinder\Domain\Service\QualitativeCategoryClassifier;
use App\AirQualityFinder\Domain\ValueObject\Concentration;
use App\AirQualityFinder\Domain\ValueObject\Source;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\TransactionManager;

/**
 * @phpstan-type PreloadedReferenceData array{
 *     0: SamplingPointReferences,
 *     1: ExistingSamplingPoints
 * }
 */
final readonly class ObservationImporter
{
    private const int BATCH_SIZE = 4000;

    public function __construct(
        private MeasurementRepositoryInterface $measurementRepository,
        private FlusherInterface $flusher,
        private TransactionManager $transactionManager,
    ) {
    }

    /**
     * @throws ApplicationException
     * @throws UnsupportedMeasurementUnitException
     * @throws UnclassifiedMeasurementException
     */
    public function import(
        ExecutionContext $context,
        ObservationRetrievalCriteria $criteria,
        ExistingPollutants $pollutants,
        ExistingSamplingPoints $samplingPoints,
        ObservationProviderInterface $provider,
    ): int {
        $importRun = $this->startImportRun($context, $criteria);

        try {
            $provider->prepare($criteria);

            $imports = $this->importObservations($pollutants, $samplingPoints, $criteria, $provider);

            $importRun->complete($imports, Date::now());

            $this->flusher->flush();

            return $imports;
        } catch (\Exception $exception) {
            $importRun->fail($exception->getMessage(), Date::now());

            $this->flusher->flush();

            throw ObservationImportException::create(\sprintf('Unable to prepare %s observation retrieval (%s) between %s and %s.', $criteria->granularity->name, $criteria->status->name, $criteria->requestedFrom->format('Y-m-d'), $criteria->requestedTo->format('Y-m-d')), $exception);
        }
    }

    /**
     * @throws ApplicationException
     * @throws UnsupportedMeasurementUnitException
     * @throws UnclassifiedMeasurementException
     */
    private function startImportRun(
        ExecutionContext $context,
        ObservationRetrievalCriteria $criteria,
    ): ImportRun {
        $metadata = ImportRunMetadata::create(
            type: $context->type,
            operation: $context->operation,
            requestedFrom: $criteria->requestedFrom,
            requestedTo: $criteria->requestedTo,
            granularity: $context->granularity,
        );

        $importRun = ImportRun::start($metadata);

        $this->flusher->persist($importRun);
        $this->flusher->flush();

        return $importRun;
    }

    /**
     * @throws ApplicationException
     * @throws UnsupportedMeasurementUnitException
     * @throws UnclassifiedMeasurementException
     */
    private function importObservations(
        ExistingPollutants $pollutants,
        ExistingSamplingPoints $samplingPoints,
        ObservationRetrievalCriteria $criteria,
        ObservationProviderInterface $provider,
    ): int {
        $this->transactionManager->begin();

        $measurements = [];
        $counter = 0;

        try {
            foreach ($provider->provide() as $observation) {
                $pollutantExternalId = $observation->pollutantExternalId;
                $samplingPointExternalId = $observation->samplingPointExternalId;

                if (!isset($pollutants->byExternalId[$pollutantExternalId])) {
                    throw ObservationImportException::create(\sprintf('Cannot import observation: pollutant with external identifier "%s" was not found.', $pollutantExternalId));
                }

                if (!isset($samplingPoints->byExternalId[$samplingPointExternalId])) {
                    throw ObservationImportException::create(\sprintf('Cannot import observation: sampling point with external identifier "%s" was not found.', $samplingPointExternalId));
                }

                if (self::BATCH_SIZE === \count($measurements)) {
                    $this->measurementRepository->save($measurements);
                    $counter += self::BATCH_SIZE;
                    $measurements = [];
                }

                $measurement = $this->buildMeasurement(
                    $pollutants->byExternalId[$pollutantExternalId],
                    $samplingPoints->byExternalId[$samplingPointExternalId],
                    $observation,
                    $criteria,
                );

                $measurements[] = $measurement;
            }

            if (0 !== \count($measurements)) {
                $this->measurementRepository->save($measurements);
                $counter += \count($measurements);
            }

            $this->transactionManager->commit();

            return $counter;
        } catch (\Exception $exception) {
            $this->transactionManager->rollback();

            throw $exception;
        } finally {
            $provider->cleanup();
        }
    }

    /**
     * @throws UnsupportedMeasurementUnitException
     * @throws UnclassifiedMeasurementException
     */
    private function buildMeasurement(
        Pollutant $pollutant,
        SamplingPoint $samplingPoint,
        Observation $observation,
        ObservationRetrievalCriteria $criteria,
    ): Measurement {
        $metadata = $this->buildMetadata($observation, $criteria);

        $category = QualitativeCategoryClassifier::classify($pollutant->getAbbreviation(), $metadata->concentration);

        return Measurement::create(
            samplingPoint: $samplingPoint,
            pollutant: $pollutant,
            category: $category,
            metadata: $metadata,
        );
    }

    private function buildMetadata(
        Observation $observation,
        ObservationRetrievalCriteria $criteria,
    ): MeasurementMetadata {
        $source = Source::create(
            origin: $observation->origin,
            derivation: Derivation::REPORTED
        );

        $concentration = Concentration::create(
            unit: $observation->unit,
            value: $observation->concentrationValue
        );

        return MeasurementMetadata::create(
            concentration: $concentration,
            source: $source,
            granularity: $criteria->granularity,
            status: $criteria->status,
            samplingStart: Date::parse($observation->samplingStart),
            samplingEnd: Date::parse($observation->samplingEnd)
        );
    }
}
