<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\DTO;

use App\AirQualityFinder\Domain\Enum\TemporalGranularity;
use App\AirQualityFinder\Domain\Enum\ValidityStatus;
use App\AirQualityFinder\Domain\ValueObject\Concentration;
use App\AirQualityFinder\Domain\ValueObject\Source;

final readonly class MeasurementMetadata
{
    private function __construct(
        public Concentration $concentration,
        public Source $source,
        public TemporalGranularity $granularity,
        public ValidityStatus $status,
        public \DateTimeImmutable $samplingStart,
        public \DateTimeImmutable $samplingEnd,
    ) {
    }

    public static function create(
        Concentration $concentration,
        Source $source,
        TemporalGranularity $granularity,
        ValidityStatus $status,
        \DateTimeImmutable $samplingStart,
        \DateTimeImmutable $samplingEnd,
    ): self {
        return new self(
            $concentration,
            $source,
            $granularity,
            $status,
            $samplingStart,
            $samplingEnd,
        );
    }
}
