<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\SamplingPoint;

final readonly class SamplingPointCatalogItem
{
    /**
     * @param non-empty-string $externalId
     * @param non-empty-string $cityName
     */
    private function __construct(
        public string $externalId,
        public string $cityName,
    ) {
    }

    /**
     * @param non-empty-string $externalId
     * @param non-empty-string $cityName
     */
    public static function create(string $externalId, string $cityName): self
    {
        return new self($externalId, $cityName);
    }
}
