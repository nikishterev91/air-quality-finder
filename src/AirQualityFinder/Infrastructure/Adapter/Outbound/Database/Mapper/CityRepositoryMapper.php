<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Mapper;

use App\AirQualityFinder\Application\DTO\Result\ExistingCities;
use App\AirQualityFinder\Domain\Entity\City;

final readonly class CityRepositoryMapper
{
    /**
     * @param list<City> $cities
     */
    public static function map(array $cities): ExistingCities
    {
        $byName = [];

        foreach ($cities as $city) {
            $byName[$city->getName()] = $city;
        }

        return ExistingCities::create($cities, $byName);
    }
}
