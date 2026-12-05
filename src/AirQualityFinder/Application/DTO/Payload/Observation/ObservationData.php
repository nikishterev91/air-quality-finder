<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\DTO\Payload\Import;

use App\AirQualityFinder\Domain\Enum\TemporalGranularity;
use App\AirQualityFinder\Domain\Enum\ValidityStatus;

final readonly class ObservationData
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
        public TemporalGranularity $granularity,
        public ValidityStatus $validityStatus,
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
        TemporalGranularity $granularity,
        ValidityStatus $validityStatus,
        \DateTimeImmutable $samplingStart,
        \DateTimeImmutable $samplingEnd,
    ): self {
        return new self(
            $origin,
            $unit,
            $concentrationValue,
            $samplingPointExternalId,
            $pollutantExternalId,
            $granularity,
            $validityStatus,
            $samplingStart,
            $samplingEnd
        );
    }
}
