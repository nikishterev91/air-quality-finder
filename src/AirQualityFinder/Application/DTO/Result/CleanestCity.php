<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Result;

use App\AirQualityFinder\Domain\Enum\PollutantAbbreviation;

/**
 * @phpstan-type  CleanestCityData array{
 *     city_name: non-empty-string,
 *     aqi_category: non-empty-string,
 *     aqi_value: float,
 *     pollutant_name: non-empty-string,
 *     pollutant_abbreviation: non-empty-string,
 *     pollutant_value: float,
 * }
 */
final readonly class CleanestCity
{
    /**
     * @param non-empty-string $cityName
     * @param non-empty-string $airQualityCategory
     */
    private function __construct(
        private string $cityName,
        private string $airQualityCategory,
        private float $averageAirQualitySubIndex,
        private float $averageConcentration,
        private PollutantAbbreviation $dominantPollutantAbbreviation,
    ) {
    }

    /**
     * @param non-empty-string $cityName
     * @param non-empty-string $airQualityCategory
     */
    public static function create(
        string $cityName,
        string $airQualityCategory,
        float $averageAirQualitySubIndex,
        PollutantAbbreviation $dominantPollutantAbbreviation,
        float $averageConcentration,
    ): self {
        return new self(
            $cityName,
            $airQualityCategory,
            $averageAirQualitySubIndex,
            $averageConcentration,
            $dominantPollutantAbbreviation,
        );
    }

    /**
     * @return CleanestCityData
     */
    public function toArray(): array
    {
        return [
            'city_name' => $this->cityName,
            'aqi_category' => $this->airQualityCategory,
            'aqi_value' => $this->averageAirQualitySubIndex,
            'pollutant_name' => $this->dominantPollutantAbbreviation->scientificName(),
            'pollutant_abbreviation' => $this->dominantPollutantAbbreviation->value,
            'pollutant_value' => $this->averageConcentration,
        ];
    }
}
