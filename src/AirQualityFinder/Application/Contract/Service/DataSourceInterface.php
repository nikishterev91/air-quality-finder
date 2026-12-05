<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Service;

use App\AirQualityFinder\Application\Contract\DTO\Payload\Import\ObservationData;
use App\AirQualityFinder\Application\DTO\Input\ObservationRetrievalCriteria;

interface DataSourceInterface
{
    /**
     * @return \Generator<int, ObservationData>
     */
    public function provide(ObservationRetrievalCriteria $criteria);
}
