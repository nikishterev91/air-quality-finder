<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Adapter;

interface SamplingPointRepositoryInterface
{
    /**
     * @return list<non-empty-string>
     */
    public function findAllExternalIds(): array;
}
