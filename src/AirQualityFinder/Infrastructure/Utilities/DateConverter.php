<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Utilities;

use Carbon\CarbonImmutable;

final readonly class DateConverter
{
    public static function fromString(string $date, string $timezone): CarbonImmutable
    {
        $timezoneObject = new \DateTimeZone($timezone);

        return CarbonImmutable::parse($date, $timezoneObject);
    }

    /**
     * @param non-empty-string $timezone
     * @param non-empty-string $format
     */
    public static function formatDateTime(\DateTimeImmutable $dateTime, string $timezone, string $format): string
    {
        return CarbonImmutable::instance($dateTime)
            ->setTimezone($timezone)
            ->format($format);
    }
}
