<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Service;

use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;
use App\AirQualityFinder\Application\Exception\ApiClientException;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Domain\Exception\InvalidImportRunStateException;

interface MonitorCatalogCoordinatorInterface extends CoordinatorInterface
{
    /**
     * @throws ApplicationException
     * @throws ApiClientException
     * @throws InvalidImportRunStateException
     */
    public function coordinate(ExecutionContext $context): int;
}
