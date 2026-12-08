<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Service;

use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;

interface AirQualityAggregationCoordinatorInterface extends CoordinatorInterface
{
    public function coordinate(ExecutionContext $context): int;
}
