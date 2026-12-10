<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Adapter;

use App\AirQualityFinder\Application\DTO\Input\ObservationRetrievalCriteria;
use App\AirQualityFinder\Application\DTO\Payload\Observation;
use App\AirQualityFinder\Application\DTO\Result\DailyDominantPollutantConcentration;
use App\AirQualityFinder\Application\Exception\DatabaseAccessRepositoryException;
use App\AirQualityFinder\Domain\Entity\Measurement;

interface MeasurementRepositoryInterface
{
    /**
     * @return \Generator<int, Observation>
     *
     * @throws DatabaseAccessRepositoryException
     */
    public function iterateMaximumDailyConcentrations(ObservationRetrievalCriteria $criteria): \Generator;

    /**
     * @return \Generator<int, DailyDominantPollutantConcentration>
     *
     * @throws DatabaseAccessRepositoryException
     */
    public function iterateDailyDominantPollutantConcentrations(
        \DateTimeImmutable $samplingStart,
        \DateTimeImmutable $samplingEnd,
    ): \Generator;

    /**
     * @param list<Measurement> $measurements
     *
     * @throws DatabaseAccessRepositoryException
     */
    public function save(array $measurements): void;

    /**
     * @throws DatabaseAccessRepositoryException
     */
    public function delete(int $archivedCount, \DateTimeImmutable $cutoff): int;
}
