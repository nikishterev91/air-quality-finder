<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea\Api;

use App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\City\CityCatalogItem;
use App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\City\CityCatalogItems;
use App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\MonitoringCatalogItems;
use App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\Pollutant\PollutantCatalogItem;
use App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\Pollutant\PollutantCatalogItems;
use App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\SamplingPoint\SamplingPointCatalogItem;
use App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\SamplingPoint\SamplingPointCatalogItems;
use App\AirQualityFinder\Domain\Enum\PollutantAbbreviation;

/**
 * @phpstan-import-type CityResponsePayload          from EeaResponseValidator
 * @phpstan-import-type CitySamplingPointData        from EeaApiClient
 * @phpstan-import-type PollutantResponsePayload     from EeaResponseValidator
 */
final readonly class EeaMonitoringCatalogMapper
{
    /**
     * @param list<CityResponsePayload>      $cityData
     * @param list<CitySamplingPointData>    $samplingPointData
     * @param list<PollutantResponsePayload> $pollutantData
     */
    public static function map(array $cityData, array $samplingPointData, array $pollutantData): MonitoringCatalogItems
    {
        $cityItems = \array_map(
            static fn (array $data): CityCatalogItem => CityCatalogItem::create(
                countryCode: $data['countryCode'],
                cityName: $data['cityName']
            ),
            $cityData,
        );

        $samplingPointItems = \array_map(
            static fn (array $data): SamplingPointCatalogItem => SamplingPointCatalogItem::create(
                externalId: $data['localid'],
                cityName: $data['cityName'],
            ),
            $samplingPointData,
        );

        $pollutantItems = \array_map(
            static fn (array $data): PollutantCatalogItem => PollutantCatalogItem::create(
                externalId: (string) $data['code'],
                abbreviation: PollutantAbbreviation::from($data['notation']),
            ),
            $pollutantData,
        );

        return MonitoringCatalogItems::create(
            pollutantItems: PollutantCatalogItems::create($pollutantItems),
            cityItems: CityCatalogItems::create($cityItems),
            samplingPointItems: SamplingPointCatalogItems::create($samplingPointItems),
        );
    }
}
