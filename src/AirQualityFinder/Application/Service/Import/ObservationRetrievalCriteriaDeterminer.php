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
use App\AirQualityFinder\Application\Exception\RequestedDateNotDefinedException;
use App\AirQualityFinder\Application\Utilities\Date;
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
     */
    public function determineRetrievalCriteria(
        ExecutionContext $importRequest,
        ExistingPollutants $pollutants,
        SamplingPointReferences $references,
    ): ObservationRetrievalCriteria {
        $cityNames = $references->getUniqueCityNames();
        $externalIds = $references->getSamplingPointExternalIds();

        if ([] === $cityNames || [] === $externalIds) {
            throw ObservationImportPrerequisitesException::create('Cannot determine import retrieval criteria because sampling point reference data is missing.');
        }

        $validityStatus = $this->determineValidityStatus($importRequest->granularity);
        [$from, $to] = $this->determineRetrievalPeriod($importRequest);

        return ObservationRetrievalCriteria::create(
            cityNames: $cityNames,
            samplingPointIdentifiers: $externalIds,
            pollutantIdentifiers: \array_keys($pollutants->byExternalId),
            granularity: $importRequest->granularity,
            status: $validityStatus,
            requestedFrom: $from,
            requestedTo: $to
        );
    }

    private function determineValidityStatus(TemporalGranularity $granularity): ValidityStatus
    {
        return TemporalGranularity::HOURLY === $granularity
            ? ValidityStatus::PRELIMINARY_UP_TO_DATE
            : ValidityStatus::VALIDATED;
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

        // Prevent overlapping
        return [Date::addHour($latestDate), Date::now()];
    }
}
