<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Adapter;

use App\AirQualityFinder\Application\DTO\Result\ExistingPollutants;

interface PollutantRepositoryInterface
{
    public function fetchAll(): ExistingPollutants;

    /**
     * @return list<non-empty-string>
     */
    public function findAllExternalIds(): array;
}
