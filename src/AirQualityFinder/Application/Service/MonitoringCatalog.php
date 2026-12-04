<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service;

use App\AirQualityFinder\Application\Contract\Adapter\ApiClientCatalogInterface;
use App\AirQualityFinder\Application\Contract\Adapter\CityRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Adapter\FlusherInterface;
use App\AirQualityFinder\Application\Contract\Adapter\SamplingPointRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Adapter\TransactionManagerInterface;
use App\AirQualityFinder\Application\Contract\Service\MonitoringCatalogInterface;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Application\Exception\CatalogSynchronizationException;
use App\AirQualityFinder\Domain\Entity\City;
use App\AirQualityFinder\Domain\Entity\SamplingPoint;

final readonly class MonitoringCatalog implements MonitoringCatalogInterface
{
    public function __construct(
        private CityRepositoryInterface $cityRepository,
        private SamplingPointRepositoryInterface $samplingPointRepository,
        private ApiClientCatalogInterface $apiClientCatalog,
        private FlusherInterface $flusher,
        private TransactionManagerInterface $transactionManager,
    ) {
    }

    /**
     * @throws ApplicationException
     * @throws CatalogSynchronizationException
     */
    public function synchronize(): void
    {
        $cities = $this->cityRepository->findAll();
        $citiesByName = [];

        foreach ($cities as $city) {
            $citiesByName[$city->getName()] = $city;
        }

        $externalIds = $this->samplingPointRepository->findAllExternalIds();

        $catalog = $this->apiClientCatalog->fetch();

        try {
            $this->transactionManager->begin();

            foreach ($catalog->items as $item) {
                $cityName = $item->cityName;
                $externalId = $item->externalId;

                if (!isset($citiesByName[$cityName])) {
                    $city = City::create($cityName);
                    $this->flusher->persist($city);

                    $citiesByName[$cityName] = $city;
                }

                if (\in_array($externalId, $externalIds, true)) {
                    continue;
                }

                $samplingPoint = SamplingPoint::create($externalId);
                $this->flusher->persist($samplingPoint);

                $externalIds[] = $externalId;

                $citiesByName[$cityName]->addSamplingPoint($samplingPoint);
            }

            $this->flusher->flush();
            $this->transactionManager->commit();
        } catch (\Exception $exception) {
            $this->transactionManager->rollback();

            throw CatalogSynchronizationException::create('Failed to synchronize the monitoring catalog.', $exception);
        }
    }
}
