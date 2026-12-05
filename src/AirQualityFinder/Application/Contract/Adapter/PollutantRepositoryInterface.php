<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Adapter;

use App\AirQualityFinder\Domain\Entity\Pollutant;

interface PollutantRepositoryInterface
{
    /**
     * @return list<Pollutant>
     */
    public function findAll(): array;

    /**
     * @return list<non-empty-string>
     */
    public function findAllExternalIds(): array;
}
