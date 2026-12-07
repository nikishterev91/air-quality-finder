<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Enum;

enum ImportOperation: string
{
    case REFERENCE_SYNC = 'reference_sync';
    case DAILY_IMPORT = 'daily_import';
    case HOURLY_IMPORT = 'hourly_import';
    case HOURLY_DERIVATION = 'hourly_sub_index_modelling';
    case DAILY_DERIVATION = 'daily_sub_index_modelling';
    case CITY_AIR_QUALITY_AGGREGATION = 'city_air_quality_aggregation';
}
