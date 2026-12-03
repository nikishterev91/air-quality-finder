<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\DTO;

use App\AirQualityFinder\Domain\Enum\ImportOperation;
use App\AirQualityFinder\Domain\Enum\ImportType;
use App\AirQualityFinder\Domain\Enum\TemporalGranularity;

final readonly class ImportRunMetadata
{
    private function __construct(
        public ImportType $type,
        public ImportOperation $operation,
        public ?TemporalGranularity $granularity,
        public \DateTimeImmutable $requestedFrom,
        public \DateTimeImmutable $requestedTo,
        public \DateTimeImmutable $startedAt,
    ) {
    }

    public static function create(
        ImportType $type,
        ImportOperation $operation,
        \DateTimeImmutable $requestedFrom,
        \DateTimeImmutable $requestedTo,
        \DateTimeImmutable $startedAt,
        ?TemporalGranularity $granularity = null,
    ): self {
        return new self($type, $operation, $granularity, $requestedFrom, $requestedTo, $startedAt);
    }
}
