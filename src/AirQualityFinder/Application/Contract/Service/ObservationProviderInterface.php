<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Service;

use App\AirQualityFinder\Application\DTO\Input\ObservationRetrievalCriteria;
use App\AirQualityFinder\Application\DTO\Payload\Observation;

interface ObservationProviderInterface
{
    public function prepare(ObservationRetrievalCriteria $criteria): void;

    /**
     * @return \Generator<int, Observation>
     */
    public function provide(): \Generator;

    public function cleanup(): void;
}
