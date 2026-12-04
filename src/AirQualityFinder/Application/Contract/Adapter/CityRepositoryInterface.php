<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Adapter;

use App\AirQualityFinder\Domain\Entity\City;

interface CityRepositoryInterface
{
    /**
     * @return list<City>
     */
    public function findAll(): array;
}
