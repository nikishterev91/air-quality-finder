<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\City;

final readonly class CityCatalogItem
{
    /**
     * @param non-empty-string $countryCode
     * @param non-empty-string $cityName
     */
    private function __construct(
        public string $countryCode,
        public string $cityName,
    ) {
    }

    /**
     * @param non-empty-string $countryCode
     * @param non-empty-string $cityName
     */
    public static function create(string $countryCode, string $cityName): self
    {
        return new self($countryCode, $cityName);
    }
}
