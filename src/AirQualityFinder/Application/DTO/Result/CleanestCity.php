<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Result;

use App\AirQualityFinder\Domain\Enum\PollutantAbbreviation;

/**
 * @phpstan-type CleanestCityData array{
 *     success: true,
 *     city: string,
 *     category: string,
 *     averageAqi: float,
 *     dominantPollutant: array{
 *         name: string,
 *         abbreviation: value-of<PollutantAbbreviation>,
 *         value: float,
 *         unit: string
 *     }
 * }
 */
final readonly class CleanestCity
{
    private function __construct(
        private string $cityName,
        private string $airQualityCategory,
        private float $averageAirQualitySubIndex,
        private float $averageConcentration,
        private PollutantAbbreviation $dominantPollutantAbbreviation,
        private string $concentrationUnit,
    ) {
    }

    public static function create(
        string $cityName,
        string $airQualityCategory,
        float $averageAirQualitySubIndex,
        PollutantAbbreviation $dominantPollutantAbbreviation,
        float $averageConcentration,
        string $concentrationUnit,
    ): self {
        return new self(
            $cityName,
            $airQualityCategory,
            $averageAirQualitySubIndex,
            $averageConcentration,
            $dominantPollutantAbbreviation,
            $concentrationUnit,
        );
    }

    /**
     * @return CleanestCityData
     */
    public function toArray(): array
    {
        return [
            'success' => true,
            'city' => $this->cityName,
            'category' => $this->airQualityCategory,
            'averageAqi' => $this->averageAirQualitySubIndex,
            'dominantPollutant' => [
                'name' => $this->dominantPollutantAbbreviation->scientificName(),
                'abbreviation' => $this->dominantPollutantAbbreviation->value,
                'value' => $this->averageConcentration,
                'unit' => $this->concentrationUnit,
            ],
        ];
    }
}
