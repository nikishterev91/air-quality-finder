<?php

declare(strict_types=1);

namespace App\Infrastructure\Adapter\Outbound\Database;

use App\AirQualityFinder\Application\DTO\Result\SamplingPointReference;
use App\AirQualityFinder\Application\DTO\Result\SamplingPointReferences;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Repository\SamplingPointRepository;

/**
 * @phpstan-import-type SamplingPointReferenceData from SamplingPointRepository
 */
final readonly class SamplingPointRepositoryMapper
{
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
