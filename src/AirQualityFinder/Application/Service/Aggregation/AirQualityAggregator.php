<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service\Aggregation;

use App\AirQualityFinder\Application\Contract\Adapter\FlusherInterface;
use App\AirQualityFinder\Application\Contract\Adapter\TransactionManagerInterface;
use App\AirQualityFinder\Application\DTO\Result\DailyDominantPollutantConcentration;
use App\AirQualityFinder\Application\DTO\Result\ExistingCities;
use App\AirQualityFinder\Application\DTO\Result\ExistingPollutants;
use App\AirQualityFinder\Application\Exception\AirQualityAggregationException;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Application\Exception\CityNotFoundException;
use App\AirQualityFinder\Application\Exception\PollutantNotFoundException;
use App\AirQualityFinder\Application\Utilities\Date;
use App\AirQualityFinder\Domain\DTO\ImportRunMetadata;
use App\AirQualityFinder\Domain\Entity\AverageCityAirQuality;
use App\AirQualityFinder\Domain\Entity\ImportRun;
use App\AirQualityFinder\Domain\Enum\Derivation;
use App\AirQualityFinder\Domain\Enum\ImportOperation;
use App\AirQualityFinder\Domain\Enum\ImportType;
use App\AirQualityFinder\Domain\Enum\TemporalGranularity;
use App\AirQualityFinder\Domain\Exception\UnclassifiedMeasurementException;
use App\AirQualityFinder\Domain\Exception\UnsupportedMeasurementUnitException;
use App\AirQualityFinder\Domain\Service\QualitativeCategoryClassifier;
use App\AirQualityFinder\Domain\ValueObject\Concentration;
use App\AirQualityFinder\Domain\ValueObject\Source;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Repository\AverageCityAirQualityRepository;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Repository\MeasurementRepository;

final readonly class AirQualityAggregator
{
    private const int MAX_BATCH_SIZE = 1_000;

    public function __construct(
        private FlusherInterface $flusher,
        private TransactionManagerInterface $transactionManager,
        private MeasurementRepository $measurementRepository,
        private AverageCityAirQualityRepository $airQualityRepository,
    ) {
    }

    /**
     * @throws ApplicationException
     */
    public function aggregate(
        ExistingCities $cities,
        ExistingPollutants $pollutants,
        ImportType $type,
        \DateTimeImmutable $samplingStart,
        \DateTimeImmutable $samplingEnd,
    ): int {
        $importRun = $this->startImportRun($type, $samplingStart, $samplingEnd);

        $this->transactionManager->begin();

        $airQualityAverages = [];
        $counter = 0;

        try {
            foreach ($this->measurementRepository->iterateDailyDominantPollutantConcentrations(
                $samplingStart, $samplingEnd
            ) as $metrics) {
                if (self::MAX_BATCH_SIZE === \count($airQualityAverages)) {
                    $this->airQualityRepository->save($airQualityAverages);

                    $counter += self::MAX_BATCH_SIZE;
                    $airQualityAverages = [];
                }

                $airQualityAverages[] = $this->buildAverages($cities, $pollutants, $metrics);
            }

            if (\count($airQualityAverages) > 0) {
                $this->airQualityRepository->save($airQualityAverages);
                $counter += \count($airQualityAverages);
            }

            $this->transactionManager->commit();

            $importRun->complete($counter, Date::now());

            $this->flusher->flush();

            return $counter;
        } catch (\Exception $exception) {
            $this->transactionManager->rollback();

            $importRun->fail($exception->getMessage(), Date::now());

            $this->flusher->flush();

            throw AirQualityAggregationException::create(\sprintf('Failed to aggregate air quality measurements for import type "%s" and sampling period "%s" to "%s" ', $type->value, $samplingStart->format('Y-m-d'), $samplingEnd->format('Y-m-d')), previous: $exception);
        }
    }

    /**
     * @throws ApplicationException
     * @throws UnsupportedMeasurementUnitException
     * @throws UnclassifiedMeasurementException
     */
    private function startImportRun(
        ImportType $type,
        \DateTimeImmutable $samplingStart,
        \DateTimeImmutable $samplingEnd,
    ): ImportRun {
        $metadata = ImportRunMetadata::create(
            type: $type,
            operation: ImportOperation::CITY_AIR_QUALITY_AGGREGATION,
            requestedFrom: $samplingStart,
            requestedTo: $samplingEnd,
            granularity: TemporalGranularity::DAILY,
        );

        $importRun = ImportRun::start($metadata);

        $this->flusher->persist($importRun);
        $this->flusher->flush();

        return $importRun;
    }

    /**
     * @throws CityNotFoundException
     * @throws PollutantNotFoundException
     */
    private function buildAverages(
        ExistingCities $cities,
        ExistingPollutants $pollutants,
        DailyDominantPollutantConcentration $metrics,
    ): AverageCityAirQuality {
        $source = Source::create(
            origin: $metrics->sourceOrigin,
            derivation: Derivation::MODELLED
        );

        $concentration = Concentration::create(
            unit: $metrics->concentrationUnit,
            value: $metrics->averageConcentrationValue
        );

        $category = QualitativeCategoryClassifier::classify(
            abbreviation: $metrics->dominantPollutantAbbreviation,
            concentration: $concentration,
        );

        return AverageCityAirQuality::create(
            city: $cities->locate($metrics->cityName),
            dominantPollutant: $pollutants->locate($metrics->dominantPollutantAbbreviation->value),
            source: $source,
            qualitativeCategory: $category,
            averageConcentration: $concentration,
            temporalGranularity: TemporalGranularity::DAILY,
            measuredAt: $metrics->measuredAt,
        );
    }
}
