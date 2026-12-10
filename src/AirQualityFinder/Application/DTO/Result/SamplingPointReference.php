<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Result;

use Ramsey\Uuid\UuidInterface;

final readonly class SamplingPointReference
{
    /**
     * @param non-empty-string $cityName
     * @param non-empty-string $externalId
     */
    private function __construct(
        public string $cityName,
        public string $externalId,
        public UuidInterface $samplingPointId,
    ) {
    }

    /**
     * @param non-empty-string $cityName
     * @param non-empty-string $externalId
     */
    public static function create(string $cityName, string $externalId, UuidInterface $samplingPointId): self
    {
        return new self($cityName, $externalId, $samplingPointId);
    }
}
