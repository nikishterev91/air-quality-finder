<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Result;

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
     * @param list<City> $cities
     */
    public static function create(array $cities): self
    {
        return new self($cities, self::byName($cities));
    }

    /**
     * @param list<City> $cities
     *
     * @return array<string, City>
     */
    public static function byName(array $cities): array
    {
        $byName = [];

        foreach ($cities as $city) {
            $byName[$city->getName()] = $city;
        }

        return $byName;
    }
}
