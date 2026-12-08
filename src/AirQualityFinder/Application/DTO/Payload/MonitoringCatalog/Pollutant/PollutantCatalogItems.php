<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\Pollutant;

final readonly class PollutantCatalogItems
{
    /**
     * @param list<PollutantCatalogItem> $items
     */
    private function __construct(
        public array $items,
    ) {
    }

    /**
     * @param list<PollutantCatalogItem> $items
     */
    public static function create(array $items): self
    {
        return new self($items);
    }
}
