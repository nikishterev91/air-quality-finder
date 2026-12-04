<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\SamplingPoint;

final readonly class SamplingPointCatalogItems
{
    /**
     * @param list<SamplingPointCatalogItem> $items
     */
    private function __construct(
        public array $items,
    ) {
    }

    /**
     * @param list<SamplingPointCatalogItem> $items
     */
    public static function create(array $items): self
    {
        return new self($items);
    }
}
