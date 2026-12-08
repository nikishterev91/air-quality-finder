<?php

namespace App\AirQualityFinder\Application\Contract\Adapter;

use App\AirQualityFinder\Application\Exception\DatabaseAccessRepositoryException;
use App\AirQualityFinder\Domain\Entity\AverageCityAirQuality;

interface AverageCityAirQualityRepositoryInterface
{
    /**
     * @param list<AverageCityAirQuality> $averageAirQualityData
     *
     * @throws DatabaseAccessRepositoryException
     */
    public function save(array $averageAirQualityData): void;
}
