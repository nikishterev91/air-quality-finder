<?php

namespace App\AirQualityFinder\Application\Contract\Adapter;

use App\AirQualityFinder\Application\DTO\Payload\AirQualityPeriod;
use App\AirQualityFinder\Application\DTO\Result\CleanestCity;
use App\AirQualityFinder\Application\Exception\DatabaseAccessRepositoryException;
use App\AirQualityFinder\Domain\Entity\AverageCityAirQuality;

interface AverageCityAirQualityRepositoryInterface
{
    /**
     * @throws DatabaseAccessRepositoryException
     */
    public function findLatestAggregationDate(): ?string;

    /**
     * @throws DatabaseAccessRepositoryException
     */
    public function findCleanestCity(AirQualityPeriod $period): CleanestCity;

    /**
     * @param list<AverageCityAirQuality> $aggregativeData
     *
     * @throws DatabaseAccessRepositoryException
     */
    public function save(array $aggregativeData): void;

    public function delete(int $archivedCount, string $cutoff): int;
}
