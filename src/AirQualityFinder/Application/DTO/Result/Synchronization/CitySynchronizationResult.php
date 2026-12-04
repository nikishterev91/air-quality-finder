<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Result\Synchronization;

use App\AirQualityFinder\Domain\Entity\City;

final readonly class CitySynchronizationResult
{
    /**
     * @param array<string, City> $citiesByName
     */
    private function __construct(
        public int $createdCount,
        public array $citiesByName,
    ) {
    }

    /**
     * @param array<string, City> $citiesByName
     */
    public static function create(
        int $createdCount,
        array $citiesByName,
    ): self {
        return new self($createdCount, $citiesByName);
    }
}
