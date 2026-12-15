<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service;

use App\AirQualityFinder\Application\Contract\Service\ApplicationCoordinatorInterface;
use App\AirQualityFinder\Application\Contract\Service\CoordinatorInterface;
use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;
use App\AirQualityFinder\Application\Exception\ApiClientException;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Application\Exception\ArchivingException;
use App\AirQualityFinder\Application\Exception\DataSourceException;
use App\AirQualityFinder\Application\Service\Aggregation\AirQualityAggregationCoordinator;
use App\AirQualityFinder\Application\Service\Archive\AirQualityArchiveCoordinator;
use App\AirQualityFinder\Application\Service\Import\ObservationImportCoordinator;
use App\AirQualityFinder\Application\Service\Synchronization\MonitorCatalogCoordinator;
use App\AirQualityFinder\Domain\Exception\InvalidConcentrationValueException;
use App\AirQualityFinder\Domain\Exception\InvalidImportRunStateException;
use App\AirQualityFinder\Domain\Exception\UnclassifiedMeasurementException;
use App\AirQualityFinder\Domain\Exception\UnsupportedMeasurementUnitException;

final readonly class ApplicationCoordinator implements ApplicationCoordinatorInterface
{
    public function __construct(
        private MonitorCatalogCoordinator $monitorCatalogCoordinator,
        private ObservationImportCoordinator $observationImportCoordinator,
        private AirQualityAggregationCoordinator $aggregationCoordinator,
        private AirQualityArchiveCoordinator $archiveCoordinator,
    ) {
    }

    /**
     * @throws ApplicationException
     * @throws ApiClientException
     * @throws DataSourceException
     * @throws ArchivingException
     * @throws InvalidConcentrationValueException
     * @throws UnsupportedMeasurementUnitException
     * @throws UnclassifiedMeasurementException
     * @throws InvalidImportRunStateException
     */
    public function coordinate(ExecutionContext $context, CoordinatorInterface $coordinator): int
    {
        if ($coordinator instanceof MonitorCatalogCoordinator) {
            return $this->monitorCatalogCoordinator->coordinate($context);
        }

        if ($coordinator instanceof ObservationImportCoordinator) {
            return $this->observationImportCoordinator->coordinate($context);
        }

        if ($coordinator instanceof AirQualityAggregationCoordinator) {
            return $this->aggregationCoordinator->coordinate($context);
        }

        return $this->archiveCoordinator->coordinate($context);
    }
}
