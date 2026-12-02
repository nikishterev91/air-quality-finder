<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Enum;

enum ImportType: string
{
    case HISTORICAL_BACKFILL = 'historical_backfill';
    case DAILY_SYNC = 'daily_sync';
}
