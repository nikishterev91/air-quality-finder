<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Service;

use App\AirQualityFinder\Application\Exception\ApiClientException;
use App\AirQualityFinder\Domain\Enum\ImportType;

interface MonitoringCatalogInterface
{
    /**
     * @throws ApiClientException
     */
    public function monitor(ImportType $importType): int;
}
