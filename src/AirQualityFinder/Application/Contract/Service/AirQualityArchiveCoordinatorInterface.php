<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Service;

use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;
use App\AirQualityFinder\Application\Exception\ApplicationException;

interface AirQualityArchiveCoordinatorInterface extends CoordinatorInterface
{
    /**
     * @throws ApplicationException
     */
    public function coordinate(ExecutionContext $context): int;
}
