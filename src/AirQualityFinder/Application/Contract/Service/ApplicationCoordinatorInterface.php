<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Service;

use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;
use App\AirQualityFinder\Application\Exception\ApiClientException;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Application\Exception\ArchivingException;
use App\AirQualityFinder\Application\Exception\DataSourceException;
use App\AirQualityFinder\Domain\Exception\InvalidConcentrationValueException;
use App\AirQualityFinder\Domain\Exception\InvalidImportRunStateException;
use App\AirQualityFinder\Domain\Exception\UnclassifiedMeasurementException;
use App\AirQualityFinder\Domain\Exception\UnsupportedMeasurementUnitException;

interface ApplicationCoordinatorInterface
{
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
    public function coordinate(ExecutionContext $context, CoordinatorInterface $coordinator): int;
}
