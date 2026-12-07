<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea;

use App\AirQualityFinder\Application\DTO\Payload\Observation;

/**
 * @phpstan-import-type DataSourceData from EeaDataSourceValidator
 */
final readonly class EeaDataSourceMapper
{
    private const string SOURCE_ORIGIN = 'european_environment_agency';

    private const string CONCENTRATION_UNIT = 'µg/m³';

    /**
     * @param DataSourceData $data
     */
    public static function map(array $data): Observation
    {
        return Observation::create(
            origin: self::SOURCE_ORIGIN,
            unit: self::CONCENTRATION_UNIT,
            concentrationValue: $data['concentration_value'],
            samplingPointExternalId: $data['sampling_point_external_id'],
            pollutantExternalId: (string) $data['pollutant_code'],
            samplingStart: $data['measurement_start_date'],
            samplingEnd: $data['measurement_end_date']
        );
    }
}
