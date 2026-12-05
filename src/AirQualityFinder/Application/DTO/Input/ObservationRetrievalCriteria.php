<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Input;

use App\AirQualityFinder\Domain\Enum\TemporalGranularity;
use App\AirQualityFinder\Domain\Enum\ValidityStatus;

final readonly class ObservationRetrievalCriteria
{
    /**
     * @param list<non-empty-string> $cityNames
     * @param list<non-empty-string> $samplingPointIdentifiers
     */
    private function __construct(
        public array $cityNames,
        public array $samplingPointIdentifiers,
        public TemporalGranularity $granularity,
        public ValidityStatus $status,
        public \DateTimeImmutable $requestedFrom,
        public \DateTimeImmutable $requestedTo,
    ) {
    }

    /**
     * @param list<non-empty-string> $cityNames
     * @param list<non-empty-string> $samplingPointIdentifiers
     */
    public static function create(
        array $cityNames,
        array $samplingPointIdentifiers,
        TemporalGranularity $granularity,
        ValidityStatus $status,
        \DateTimeImmutable $requestedFrom,
        \DateTimeImmutable $requestedTo,
    ): self {
        return new self(
            $cityNames,
            $samplingPointIdentifiers,
            $granularity,
            $status,
            $requestedFrom,
            $requestedTo
        );
    }
}
