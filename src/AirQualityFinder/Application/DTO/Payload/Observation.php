<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Payload;

use App\AirQualityFinder\Application\Utilities\Date;

final readonly class Observation
{
    /**
     * @param non-empty-string $origin
     * @param non-empty-string $unit
     * @param numeric-string   $concentrationValue
     * @param non-empty-string $samplingPointExternalId
     * @param non-empty-string $pollutantExternalId,
     */
    private function __construct(
        public string $origin,
        public string $unit,
        public string $concentrationValue,
        public string $samplingPointExternalId,
        public string $pollutantExternalId,
        public \DateTimeImmutable $samplingStart,
        public \DateTimeImmutable $samplingEnd,
    ) {
    }

    /**
     * @param non-empty-string $origin
     * @param non-empty-string $unit
     * @param numeric-string   $concentrationValue
     * @param non-empty-string $samplingPointExternalId
     * @param non-empty-string $pollutantExternalId,
     */
    public static function create(
        string $origin,
        string $unit,
        string $concentrationValue,
        string $samplingPointExternalId,
        string $pollutantExternalId,
        string $samplingStart,
        string $samplingEnd,
    ): self {

        return new self(
            $origin,
            $unit,
            $concentrationValue,
            $samplingPointExternalId,
            $pollutantExternalId,
            Date::parse($samplingStart),
            Date::parse($samplingEnd),
        );
    }
}
