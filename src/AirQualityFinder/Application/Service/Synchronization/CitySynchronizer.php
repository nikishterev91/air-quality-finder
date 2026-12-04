<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service\Synchronization;

use App\AirQualityFinder\Application\Contract\Adapter\CityRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Adapter\FlusherInterface;
use App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\City\CityCatalogItems;
use App\AirQualityFinder\Application\DTO\Result\Synchronization\CitySynchronizationResult;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Domain\Entity\City;

final readonly class CitySynchronizer
{
    public function __construct(
        private CityRepositoryInterface $cityRepository,
        private FlusherInterface $flusher,
    ) {
    }

    /**
     * @throws ApplicationException
     */
    public function synchronize(CityCatalogItems $catalog): CitySynchronizationResult
    {
        $existingCities = $this->cityRepository->findAll();
        $citiesByName = [];

        foreach ($existingCities as $city) {
            $citiesByName[$city->getName()] = $city;
        }

        $createdCount = 0;
        foreach ($catalog->items as $item) {
            if (isset($citiesByName[$item->cityName])) {
                continue;
            }

            $city = City::create($item->cityName);
            $this->flusher->persist($city);

            $citiesByName[$item->cityName] = $city;
            ++$createdCount;
        }

        if ($createdCount > 0) {
            $this->flusher->flush();
        }

        return CitySynchronizationResult::create(
            createdCount: $createdCount,
            citiesByName: $citiesByName
        );
    }
}
