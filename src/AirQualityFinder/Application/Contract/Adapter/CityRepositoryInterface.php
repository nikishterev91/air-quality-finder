<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Adapter;

use App\AirQualityFinder\Application\DTO\Result\ExistingCities;

interface CityRepositoryInterface
{
    public function fetchAll(): ExistingCities;
}
