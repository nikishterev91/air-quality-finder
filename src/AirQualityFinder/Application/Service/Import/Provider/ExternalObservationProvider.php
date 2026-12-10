<?php

declare(ticks=1);

namespace App\AirQualityFinder\Application\Service\Import\Provider;

use App\AirQualityFinder\Application\Contract\Service\DataSourceInterface;
use App\AirQualityFinder\Application\Contract\Service\ObservationProviderInterface;
use App\AirQualityFinder\Application\DTO\Input\ObservationRetrievalCriteria;
use App\AirQualityFinder\Application\DTO\Payload\Observation;

final readonly class ExternalObservationProvider implements ObservationProviderInterface
{
    public function __construct(
        private DataSourceInterface $dataSource,
    ) {
    }

    public function prepare(ObservationRetrievalCriteria $criteria): void
    {
        $this->dataSource->prepare($criteria);
    }

    /**
     * @return \Generator<int, Observation>
     */
    public function provide(): \Generator
    {
        foreach ($this->dataSource->provide() as $observation) {
            yield $observation;
        }
    }

    public function cleanup(): void
    {
        $this->dataSource->cleanup();
    }
}
