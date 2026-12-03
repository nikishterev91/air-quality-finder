<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Enum;

enum PollutantAbbreviation: string
{
    case PM25 = 'PM2.5';
    case PM10 = 'PM10';
    case NO2 = 'NO2';
    case O3 = 'O3';
    case SO2 = 'SO2';

    /**
     * @return non-empty-string
     */
    public function scientificName(): string
    {
        return match ($this) {
            self::PM25 => 'Fine particulate matter',
            self::PM10 => 'Particulate matter',
            self::NO2 => 'Nitrogen dioxide',
            self::O3 => 'Ozone',
            self::SO2 => 'Sulphur dioxide',
        };
    }
}
