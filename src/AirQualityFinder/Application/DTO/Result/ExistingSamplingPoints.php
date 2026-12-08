<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Result;

use App\AirQualityFinder\Application\Exception\SamplingPointNotFoundException;
use App\AirQualityFinder\Domain\Entity\SamplingPoint;

final readonly class ExistingSamplingPoints
{
    /**
     * @param list<SamplingPoint>          $samplingPoints
     * @param array<string, SamplingPoint> $byId
     * @param array<string, SamplingPoint> $byExternalId
     */
    private function __construct(
        public array $samplingPoints,
        public array $byId,
        public array $byExternalId,
    ) {
    }

    /**
     * @param list<SamplingPoint>          $samplingPoints
     * @param array<string, SamplingPoint> $byId
     * @param array<string, SamplingPoint> $byExternalId
     */
    public static function create(array $samplingPoints, array $byId, array $byExternalId): self
    {
        return new self($samplingPoints, $byId, $byExternalId);
    }

    /**
     * @throws SamplingPointNotFoundException
     */
    public function locate(string $externalId): SamplingPoint
    {
        return $this->byId[$externalId]
            ?? $this->byExternalId[$externalId]
            ?? throw SamplingPointNotFoundException::create(\sprintf('Unable to locate sampling point using identifier "%s".', $externalId));
    }
}
