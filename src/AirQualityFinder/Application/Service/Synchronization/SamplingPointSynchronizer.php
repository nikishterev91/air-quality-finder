<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service\Synchronization;

use App\AirQualityFinder\Application\Contract\Adapter\FlusherInterface;
use App\AirQualityFinder\Application\Contract\Adapter\SamplingPointRepositoryInterface;
use App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\SamplingPoint\SamplingPointCatalogItems;
use App\AirQualityFinder\Application\DTO\Result\Synchronization\CitySynchronizationResult;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Application\Exception\CatalogSynchronizationException;
use App\AirQualityFinder\Domain\Entity\SamplingPoint;

final readonly class SamplingPointSynchronizer
{
    public function __construct(
        private SamplingPointRepositoryInterface $samplingPointRepository,
        private FlusherInterface $flusher,
    ) {
    }

    /**
     * @throws ApplicationException
     */
    public function synchronize(SamplingPointCatalogItems $catalog, CitySynchronizationResult $result): int
    {
        $existingExternalIds = \array_fill_keys(
            $this->samplingPointRepository->findAllExternalIds(),
            true
        );

        $createdCount = 0;

        foreach ($catalog->items as $item) {
            if (isset($existingExternalIds[$item->externalId])) {
                continue;
            }

            if (!isset($result->citiesByName[$item->cityName])) {
                throw CatalogSynchronizationException::create(\sprintf('Cannot synchronize sampling point "%s": city "%s" was not found.', $item->externalId, $item->cityName));
            }

            $city = $result->citiesByName[$item->cityName];
            $samplingPoint = SamplingPoint::create($item->externalId);

            $city->addSamplingPoint($samplingPoint);
            $this->flusher->persist($samplingPoint);

            $existingExternalIds[$item->externalId] = true;
            ++$createdCount;
        }

        if ($createdCount > 0) {
            $this->flusher->flush();
        }

        return $createdCount;
    }
}
