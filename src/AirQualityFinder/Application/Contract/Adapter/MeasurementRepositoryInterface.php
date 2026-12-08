<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Adapter;

use App\AirQualityFinder\Application\DTO\Input\ObservationRetrievalCriteria;
use App\AirQualityFinder\Application\DTO\Payload\Observation;
use App\AirQualityFinder\Application\Exception\DatabaseAccessRepositoryException;
use App\AirQualityFinder\Domain\Entity\Measurement;

interface MeasurementRepositoryInterface
{
    /**
     * @param list<Measurement> $measurements
     *
     * @throws DatabaseAccessRepositoryException
     */
    public function save(array $measurements): void;

    /**
     * @return \Generator<int, Observation>
     *
     * @throws DatabaseAccessRepositoryException
     */
    public function iterateMaximumDailyConcentrations(ObservationRetrievalCriteria $criteria): \Generator;
}
