<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Service;

use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;

interface ApplicationCoordinatorInterface
{
    public function coordinate(ExecutionContext $context, CoordinatorInterface $coordinator): int;
}
