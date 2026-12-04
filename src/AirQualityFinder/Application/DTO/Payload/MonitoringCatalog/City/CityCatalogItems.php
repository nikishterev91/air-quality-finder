<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\City;

final readonly class CityCatalogItems
{
    /**
     * @param list<CityCatalogItem> $items
     */
    private function __construct(
        public array $items,
    ) {
    }

    /**
     * @param list<CityCatalogItem> $items
     */
    public static function create(array $items): self
    {
        return new self($items);
    }
}
