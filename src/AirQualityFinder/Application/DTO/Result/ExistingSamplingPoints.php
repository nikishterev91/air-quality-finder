<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Result;

use App\AirQualityFinder\Domain\Entity\SamplingPoint;

final readonly class ExistingSamplingPoints
{
    /**
     * @param list<SamplingPoint>          $samplingPoints
     * @param array<string, SamplingPoint> $byExternalId
     */
    private function __construct(
        public array $samplingPoints,
        public array $byExternalId,
    ) {
    }

    /**
     * @param list<SamplingPoint> $samplingPoints
     */
    public static function create(array $samplingPoints): self
    {
        return new self($samplingPoints, self::byExternalId($samplingPoints));
    }

    /**
     * @param list<SamplingPoint> $samplingPoints
     *
     * @return array<string, SamplingPoint>
     */
    private static function byExternalId(array $samplingPoints): array
    {
        $byExternalId = [];

        foreach ($samplingPoints as $samplingPoint) {
            $byExternalId[$samplingPoint->getExternalId()] = $samplingPoint;
        }

        return $byExternalId;
    }
}
