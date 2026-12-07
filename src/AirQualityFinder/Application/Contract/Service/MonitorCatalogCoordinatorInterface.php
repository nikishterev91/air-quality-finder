<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Service;

use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;
use App\AirQualityFinder\Application\Exception\ApiClientException;
use App\AirQualityFinder\Application\Exception\ApplicationException;

interface MonitorCatalogCoordinatorInterface extends CoordinatorInterface
{
    /**
     * @throws ApiClientException
     * @throws ApplicationException
     */
    public function coordinate(ExecutionContext $context): int;
}
