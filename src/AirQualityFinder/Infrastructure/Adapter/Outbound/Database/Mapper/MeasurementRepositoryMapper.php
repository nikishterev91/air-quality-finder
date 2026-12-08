<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Mapper;

use App\AirQualityFinder\Application\DTO\Payload\Observation;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Repository\MeasurementRepository;
use App\AirQualityFinder\Infrastructure\Utilities\DateConverter;

/**
 * @phpstan-import-type ObservationRow from MeasurementRepository
 */
final readonly class MeasurementRepositoryMapper
{
    /**
     * @param ObservationRow $row
     */
    public static function map(array $row): Observation
    {
        return Observation::create(
            origin: $row['source_origin'],
            unit: $row['concentration_unit'],
            concentrationValue: $row['max_concentration'],
            samplingPointExternalId: $row['sampling_point_id'],
            pollutantExternalId: (string) $row['pollutant_id'],
            samplingStart: $row['measurement_start_date'],
            samplingEnd: self::calculateDailyMeasurementEnd($row['measurement_start_date'])
        );
    }

    private static function calculateDailyMeasurementEnd(string $samplingStart): string
    {
        return DateConverter::formatDateTime(
            DateConverter::fromString($samplingStart, 'UTC')->addDay(),
            'UTC',
            \DateTimeInterface::ATOM
        );
    }
}
