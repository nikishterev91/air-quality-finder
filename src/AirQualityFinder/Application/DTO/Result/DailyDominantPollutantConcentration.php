<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Result;

use App\AirQualityFinder\Domain\Enum\PollutantAbbreviation;

final readonly class DailyDominantPollutantConcentration
{
    /**
     * @param non-empty-string $cityName
     * @param non-empty-string $concentrationUnit
     * @param non-empty-string $averageConcentrationValue
     * @param non-empty-string $sourceOrigin
     */
    private function __construct(
        public string $cityName,
        public string $concentrationUnit,
        public string $averageConcentrationValue,
        public string $sourceOrigin,
        public PollutantAbbreviation $dominantPollutantAbbreviation,
        public \DateTimeImmutable $measuredAt,
    ) {
    }

    /**
     * @param non-empty-string $cityName
     * @param non-empty-string $concentrationUnit
     * @param non-empty-string $averageConcentrationValue
     * @param non-empty-string $sourceOrigin
     */
    public static function create(
        string $cityName,
        string $concentrationUnit,
        string $averageConcentrationValue,
        string $sourceOrigin,
        PollutantAbbreviation $dominantPollutantAbbreviation,
        \DateTimeImmutable $measuredAt,
    ): self {
        return new self(
            $cityName,
            $concentrationUnit,
            $averageConcentrationValue,
            $sourceOrigin,
            $dominantPollutantAbbreviation,
            $measuredAt,
        );
    }
}
