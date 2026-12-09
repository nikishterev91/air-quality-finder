<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Mapper;

use App\AirQualityFinder\Application\DTO\Result\CleanestCity;
use App\AirQualityFinder\Domain\Enum\PollutantAbbreviation;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Repository\AverageCityAirQualityRepository;

/**
 * @phpstan-import-type CleanestCityData from AverageCityAirQualityRepository
 */
final readonly class AirQualityRepositoryMapper
{
    /**
     * @param CleanestCityData $data
     */
    public static function mapCleanestCity(array $data): CleanestCity
    {
        return CleanestCity::create(
            cityName: $data['city_name'],
            airQualityCategory: $data['qualitative_category'],
            averageAirQualitySubIndex: (float) $data['average_sub_index'],
            dominantPollutantAbbreviation: PollutantAbbreviation::from($data['dominant_pollutant_abbreviation']),
            averageConcentration: (float) $data['average_concentration'],
            concentrationUnit: $data['concentration_unit'],
        );
    }
}
