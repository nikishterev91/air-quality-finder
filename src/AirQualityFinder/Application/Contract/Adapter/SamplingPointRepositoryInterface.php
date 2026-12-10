<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Adapter;

use App\AirQualityFinder\Application\DTO\Result\ExistingSamplingPoints;
use App\AirQualityFinder\Application\DTO\Result\SamplingPointReferences;

interface SamplingPointRepositoryInterface
{
    /**
     * @return list<non-empty-string>
     */
    public function findAllExternalIds(): array;

    public function getReferenceData(): SamplingPointReferences;

    public function findByReference(SamplingPointReferences $reference): ExistingSamplingPoints;
}
