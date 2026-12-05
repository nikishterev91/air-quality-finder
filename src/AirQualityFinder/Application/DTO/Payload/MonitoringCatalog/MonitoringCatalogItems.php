<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog;

use App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\City\CityCatalogItems;
use App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\Pollutant\PollutantCatalogItems;
use App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\SamplingPoint\SamplingPointCatalogItems;

final readonly class MonitoringCatalogItems
{
    private function __construct(
        public PollutantCatalogItems $pollutantItems,
        public CityCatalogItems $cityItems,
        public SamplingPointCatalogItems $samplingPointItems,
    ) {
    }

    public static function create(
        PollutantCatalogItems $pollutantItems,
        CityCatalogItems $cityItems,
        SamplingPointCatalogItems $samplingPointItems,
    ): self {
        return new self($pollutantItems, $cityItems, $samplingPointItems);
    }
}
