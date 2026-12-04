<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Utilities;

use Carbon\CarbonImmutable;

final readonly class Date
{
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(
            timezone: new \DateTimeZone('UTC')
        );
    }
}
