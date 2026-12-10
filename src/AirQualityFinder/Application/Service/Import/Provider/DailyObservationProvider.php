<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service\Import\Provider;

use App\AirQualityFinder\Application\Contract\Adapter\MeasurementRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Service\ObservationProviderInterface;
use App\AirQualityFinder\Application\DTO\Input\ObservationRetrievalCriteria;
use App\AirQualityFinder\Application\Exception\DatabaseAccessRepositoryException;
use App\AirQualityFinder\Application\Exception\DataSourceException;

final class DailyObservationProvider implements ObservationProviderInterface
{
    private ?ObservationRetrievalCriteria $criteria = null;

    public function __construct(
        private MeasurementRepositoryInterface $measurementRepository,
    ) {
    }

    public function prepare(ObservationRetrievalCriteria $criteria): void
    {
        $this->criteria = $criteria;
    }

    /**
     * @throws DataSourceException
     * @throws DatabaseAccessRepositoryException
     */
    public function provide(): \Generator
    {
        if (null === $this->criteria) {
            throw DataSourceException::create('Maximum daily concentrations have not been prepared. Call prepare() before provide().');
        }

        foreach ($this->measurementRepository->iterateMaximumDailyConcentrations($this->criteria) as $observation) {
            yield $observation;
        }
    }

    public function cleanup(): void
    {
    }
}
