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
 */
final readonly class SamplingPointRepositoryMapper
{
    /**
     * @param list<SamplingPoint> $samplingPoints
     */
    public static function mapSamplingPoints(array $samplingPoints): ExistingSamplingPoints
    {
        return ExistingSamplingPoints::create($samplingPoints);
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
}
