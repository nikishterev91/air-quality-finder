<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Result;

use App\AirQualityFinder\Application\Exception\CityNotFoundException;
use App\AirQualityFinder\Domain\Entity\City;

final readonly class ExistingCities
{
    /**
     * @param list<City>          $cities
     * @param array<string, City> $byName
     */
    private function __construct(
        public array $cities,
        public array $byName,
    ) {
    }

    /**
     * @param list<City>          $cities
     * @param array<string, City> $citiesByName
     */
    public static function create(array $cities, array $citiesByName): self
    {
        return new self($cities, $citiesByName);
    }

    /**
     * @throws CityNotFoundException
     */
    public function locate(string $cityName): City
    {
        return $this->byName[$cityName]
            ?? throw CityNotFoundException::create(\sprintf('Unable to locate city using name "%s".', $cityName));
    }
}
