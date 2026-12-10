<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Inbound\Http;

use App\AirQualityFinder\Application\DTO\Payload\AirQualityPeriod;
use App\AirQualityFinder\Infrastructure\Utilities\DateConverter;

/**
 * @phpstan-import-type AirQualitySearchData from AirQualityValidator
 */
final readonly class AirQualityMapper
{
    /**
     * @param AirQualitySearchData $searchPeriod
     */
    public static function mapSearchPeriod(array $searchPeriod): AirQualityPeriod
    {
        return AirQualityPeriod::create(
            startDate: DateConverter::fromString($searchPeriod['from_date'], 'UTC'),
            endDate: DateConverter::fromString($searchPeriod['to_date'], 'UTC'),
        );
    }
}
