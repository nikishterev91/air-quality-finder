<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Mapper;

use App\AirQualityFinder\Application\DTO\Result\ExistingSamplingPoints;
use App\AirQualityFinder\Application\DTO\Result\SamplingPointReference;
use App\AirQualityFinder\Application\DTO\Result\SamplingPointReferences;
use App\AirQualityFinder\Domain\Entity\SamplingPoint;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Repository\SamplingPointRepository;

/**
 * @phpstan-import-type SamplingPointReferenceData from SamplingPointRepository
 *
 * @phpstan-type SamplingPointIdentifies array{
 *     0: array<string, SamplingPoint>,
 *     1: array<string, SamplingPoint>
 * }
 */
final readonly class SamplingPointRepositoryMapper
{
    /**
     * @param list<SamplingPoint> $samplingPoints
     */
    public static function mapSamplingPoints(array $samplingPoints): ExistingSamplingPoints
    {
        [$byId, $byExternalId] = self::mapIdentifiers($samplingPoints);

        return ExistingSamplingPoints::create($samplingPoints, $byId, $byExternalId);
    }

    /**
     * @param list<SamplingPointReferenceData> $referenceData
     */
    public static function mapReferenceData(array $referenceData): SamplingPointReferences
    {
        $references = \array_map(
            static fn (array $data): SamplingPointReference => SamplingPointReference::create(
                cityName: $data['city_name'],
                externalId: $data['external_id'],
                samplingPointId: $data['sampling_point_id'],
            ),
            $referenceData
        );

        return SamplingPointReferences::create($references);
    }

    /**
     * @param list<SamplingPoint> $samplingPoints
     *
     * @return SamplingPointIdentifies
     */
    private static function mapIdentifiers(array $samplingPoints): array
    {
        $byId = [];
        $byExternalId = [];

        foreach ($samplingPoints as $samplingPoint) {
            $byId[$samplingPoint->getId()->toString()] = $samplingPoint;
            $byExternalId[$samplingPoint->getExternalId()] = $samplingPoint;
        }

        return [$byId, $byExternalId];
    }
}
