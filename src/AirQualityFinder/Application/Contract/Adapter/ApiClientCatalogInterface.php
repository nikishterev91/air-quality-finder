<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Adapter;

use App\AirQualityFinder\Application\DTO\Payload\SamplingPointCatalogItems;

interface ApiClientCatalogInterface
{
    public function fetch(): SamplingPointCatalogItems;
}
