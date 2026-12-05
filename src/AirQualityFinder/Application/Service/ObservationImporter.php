<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service;

use App\AirQualityFinder\Application\Contract\Adapter\ImportRunRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Adapter\PollutantRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Adapter\SamplingPointRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Service\DataSourceInterface;
use App\AirQualityFinder\Application\Contract\Service\ObservationImporterInterface;
use App\AirQualityFinder\Application\DTO\Input\ObservationImportRequest;
use App\AirQualityFinder\Application\DTO\Input\ObservationRetrievalCriteria;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Application\Exception\DatabaseAccessRepositoryException;
use App\AirQualityFinder\Application\Exception\DataSourceException;
use App\AirQualityFinder\Application\Exception\ObservationImportPrerequisitesException;
use App\AirQualityFinder\Application\Utilities\Date;
use App\AirQualityFinder\Domain\Enum\ImportOperation;
use App\AirQualityFinder\Domain\Enum\ImportStatus;
use App\AirQualityFinder\Domain\Enum\ImportType;
use App\AirQualityFinder\Domain\Enum\TemporalGranularity;
use App\AirQualityFinder\Domain\Enum\ValidityStatus;
use App\Application\Exception\ObservationImportException\ObservationImportConfigurationException;

/**
 * @phpstan-type RetrievalPeriod array{
 *     0: \DateTimeImmutable,
 *     1: \DateTimeImmutable
 * }
 */
final readonly class ObservationImporter implements ObservationImporterInterface
{
    public function __construct(
        private DataSourceInterface $dataSource,
        private SamplingPointRepositoryInterface $samplingPointRepository,
        private ImportRunRepositoryInterface $importRunRepository,
        private PollutantRepositoryInterface $pollutantRepository,
    ) {
    }

    /**
     * @throws ApplicationException
     * @throws DataSourceException
     */
    public function import(ObservationImportRequest $importRequest): int
    {
        $this->validateRequestedImport($importRequest);
        $criteria = $this->determineRetrievalCriteria($importRequest);
        $this->dataSource->provide($criteria);

        return 0;
    }

    /**
     * @throws ObservationImportConfigurationException
     */
    private function validateRequestedImport(ObservationImportRequest $importRequest): void
    {
        if (
            ImportType::HISTORICAL_BACKFILL === $importRequest->type
            && (null === $importRequest->requestedFrom || null === $importRequest->requestedTo)
        ) {
            throw ObservationImportConfigurationException::create('Historical backfill requires both requested from and requested to dates.');
        }
    }

    /**
     * @throws ObservationImportPrerequisitesException
     * @throws DatabaseAccessRepositoryException
     */
    private function determineRetrievalCriteria(ObservationImportRequest $importRequest): ObservationRetrievalCriteria
    {
        $references = $this->samplingPointRepository->getReferenceData();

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
     */
    private function determineRetrievalPeriod(ObservationImportRequest $importRequest): array
    {
        if (ImportType::HISTORICAL_BACKFILL === $importRequest->type) {
            return [$importRequest->requestedFrom, $importRequest->requestedTo];
        }

        $latestDate = $this->importRunRepository->findLatestRequestedTo(
            ImportOperation::HOURLY_IMPORT,
            ImportStatus::COMPLETED
        );

        if (null === $latestDate) {
            throw ObservationImportPrerequisitesException::create('Cannot determine the observation retrieval period because no completed hourly import was found.');
        }

        return [$latestDate, Date::now()];
    }
}
