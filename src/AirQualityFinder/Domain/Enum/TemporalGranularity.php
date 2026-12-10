<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Enum;

enum TemporalGranularity: string
{
    case HOURLY = 'hourly';
    case DAILY = 'daily';
}
