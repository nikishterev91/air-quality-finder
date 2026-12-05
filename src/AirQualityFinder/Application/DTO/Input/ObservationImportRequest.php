<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Input;

use App\AirQualityFinder\Domain\Enum\ImportType;
use App\AirQualityFinder\Domain\Enum\TemporalGranularity;

final readonly class ObservationImportRequest
{
    private function __construct(
        public ImportType $type,
        public TemporalGranularity $granularity,
        public ?\DateTimeImmutable $requestedFrom,
        public ?\DateTimeImmutable $requestedTo,
    ) {
    }

    public static function create(
        ImportType $type,
        TemporalGranularity $granularity,
        ?\DateTimeImmutable $requestedFrom = null,
        ?\DateTimeImmutable $requestedTo = null,
    ): self {
        return new self($type, $granularity, $requestedFrom, $requestedTo);
    }
}
