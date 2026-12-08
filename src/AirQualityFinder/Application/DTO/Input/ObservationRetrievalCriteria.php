<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Input;

use App\AirQualityFinder\Domain\Enum\Derivation;
use App\AirQualityFinder\Domain\Enum\TemporalGranularity;
use App\AirQualityFinder\Domain\Enum\ValidityStatus;

final readonly class ObservationRetrievalCriteria
{
    /**
     * @param list<non-empty-string> $cityNames
     * @param list<non-empty-string> $samplingPointIdentifiers
     * @param list<non-empty-string> $pollutantIdentifiers
     */
    private function __construct(
        public array $cityNames,
        public array $samplingPointIdentifiers,
        public array $pollutantIdentifiers,
        public TemporalGranularity $granularity,
        public ValidityStatus $status,
        public Derivation $derivation,
        public \DateTimeImmutable $requestedFrom,
        public \DateTimeImmutable $requestedTo,
    ) {
    }

    /**
     * @param list<non-empty-string> $cityNames
     * @param list<non-empty-string> $samplingPointIdentifiers
     * @param list<non-empty-string> $pollutantIdentifiers
     */
    public static function create(
        array $cityNames,
        array $samplingPointIdentifiers,
        array $pollutantIdentifiers,
        TemporalGranularity $granularity,
        ValidityStatus $status,
        Derivation $derivation,
        \DateTimeImmutable $requestedFrom,
        \DateTimeImmutable $requestedTo,
    ): self {
        return new self(
            $cityNames,
            $samplingPointIdentifiers,
            $pollutantIdentifiers,
            $granularity,
            $status,
            $derivation,
            $requestedFrom,
            $requestedTo
        );
    }
}
