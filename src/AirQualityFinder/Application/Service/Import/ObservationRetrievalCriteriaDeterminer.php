<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service\Import;

use App\AirQualityFinder\Application\Contract\Adapter\ImportRunRepositoryInterface;
use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;
use App\AirQualityFinder\Application\DTO\Input\ObservationRetrievalCriteria;
use App\AirQualityFinder\Application\DTO\Result\ExistingPollutants;
use App\AirQualityFinder\Application\DTO\Result\SamplingPointReferences;
use App\AirQualityFinder\Application\Exception\DatabaseAccessRepositoryException;
use App\AirQualityFinder\Application\Exception\ObservationImportPrerequisitesException;
use App\AirQualityFinder\Application\Exception\ObservationRetrievalCriteriaException;
use App\AirQualityFinder\Application\Exception\RequestedDateNotDefinedException;
use App\AirQualityFinder\Application\Utilities\Date;
use App\AirQualityFinder\Domain\Enum\Derivation;
use App\AirQualityFinder\Domain\Enum\ImportOperation;
use App\AirQualityFinder\Domain\Enum\ImportStatus;
use App\AirQualityFinder\Domain\Enum\ImportType;
use App\AirQualityFinder\Domain\Enum\TemporalGranularity;
use App\AirQualityFinder\Domain\Enum\ValidityStatus;

/**
 * @phpstan-type RetrievalPeriod array{
 *      0: \DateTimeImmutable,
 *      1: \DateTimeImmutable
 *  }
 */
final readonly class ObservationRetrievalCriteriaDeterminer
{
    public function __construct(
        private ImportRunRepositoryInterface $importRunRepository,
    ) {
    }

    /**
     * @throws ObservationImportPrerequisitesException
     * @throws DatabaseAccessRepositoryException
     * @throws RequestedDateNotDefinedException
     * @throws ObservationRetrievalCriteriaException
     */
    public function determineRetrievalCriteria(
        ExecutionContext $context,
        ExistingPollutants $pollutants,
        SamplingPointReferences $references,
    ): ObservationRetrievalCriteria {
        $cityNames = $references->getUniqueCityNames();
        $samplingPointIdentifiers = $references->getSamplingPointExternalIds();
        $pollutantIdentifiers = $pollutants->getExternalIds();

        if ([] === $cityNames || [] === $samplingPointIdentifiers || [] === $pollutantIdentifiers) {
            throw ObservationImportPrerequisitesException::create('Cannot determine import retrieval criteria because sampling point or pollutant reference data is missing.');
        }

        [$from, $to] = $this->determineRetrievalPeriod($context);

        return ObservationRetrievalCriteria::create(
            cityNames: $cityNames,
            samplingPointIdentifiers: $samplingPointIdentifiers,
            pollutantIdentifiers: $pollutantIdentifiers,
            granularity: $this->determineTemporalGranularity($context->operation),
            status: $this->determineValidityStatus($context->type, $context->operation),
            derivation: $this->determineDerivation($context->operation),
            requestedFrom: $from,
            requestedTo: $to
        );
    }

    /**
     * @return RetrievalPeriod
     *
     * @throws DatabaseAccessRepositoryException
     * @throws ObservationImportPrerequisitesException
     * @throws RequestedDateNotDefinedException
     */
    private function determineRetrievalPeriod(ExecutionContext $importRequest): array
    {
        if (ImportType::HISTORICAL_BACKFILL === $importRequest->type) {
            return [$importRequest->getPeriodStart(), $importRequest->getPeriodEnd()];
        }

        $latestDate = $this->importRunRepository->findLatestByCriteria(
            ImportOperation::HOURLY_IMPORT,
            ImportStatus::COMPLETED
        );

        if (null === $latestDate) {
            throw ObservationImportPrerequisitesException::create('Cannot determine the observation retrieval period because no completed hourly import was found.');
        }

        \dump($latestDate->format('Y-m-d H:i:s'));

        // Prevent overlapping
        return [Date::addHour($latestDate), Date::now()];
    }

    private function determineValidityStatus(ImportType $type, ImportOperation $operation): ValidityStatus
    {
        if (ImportType::HISTORICAL_BACKFILL === $type && ImportOperation::DAILY_IMPORT === $operation) {
            return ValidityStatus::VALIDATED;
        }

        return ValidityStatus::PRELIMINARY_UP_TO_DATE;
    }

    /**
     * @throws ObservationRetrievalCriteriaException
     */
    private function determineTemporalGranularity(ImportOperation $operation): TemporalGranularity
    {
        return match ($operation) {
            ImportOperation::DAILY_IMPORT, ImportOperation::DAILY_DERIVATION => TemporalGranularity::DAILY,
            ImportOperation::HOURLY_IMPORT => TemporalGranularity::HOURLY,
            default => throw ObservationRetrievalCriteriaException::create(\sprintf('Cannot determine temporal granularity for import operation "%s".', $operation->value)),
        };
    }

    /**
     * @throws ObservationRetrievalCriteriaException
     */
    private function determineDerivation(ImportOperation $operation): Derivation
    {
        return match ($operation) {
            ImportOperation::DAILY_IMPORT, ImportOperation::HOURLY_IMPORT => Derivation::REPORTED,
            ImportOperation::DAILY_DERIVATION => Derivation::MODELLED,
            default => throw ObservationRetrievalCriteriaException::create(\sprintf('Cannot determine derivation for import operation "%s".', $operation->value)),
        };
    }
}
