<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Utilities;

use Carbon\CarbonImmutable;

final readonly class Date
{
    public static function parse(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date, 'UTC');
    }

    public static function addDay(\DateTimeImmutable $date): CarbonImmutable
    {
        return CarbonImmutable::instance($date)->addDay();
    }

    public static function addHour(\DateTimeImmutable $date): CarbonImmutable
    {
        return CarbonImmutable::instance($date)->addHour();
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(
            timezone: new \DateTimeZone('UTC')
        );
    }
}
