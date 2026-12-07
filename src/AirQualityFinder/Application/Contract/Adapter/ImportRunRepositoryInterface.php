<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Adapter;

use App\AirQualityFinder\Application\Exception\DatabaseAccessRepositoryException;
use App\AirQualityFinder\Domain\Enum\ImportOperation;
use App\AirQualityFinder\Domain\Enum\ImportStatus;

interface ImportRunRepositoryInterface
{
    /**
     * @throws DatabaseAccessRepositoryException
     */
    public function findLatestByCriteria(ImportOperation $operation, ImportStatus $status): ?\DateTimeImmutable;
}
