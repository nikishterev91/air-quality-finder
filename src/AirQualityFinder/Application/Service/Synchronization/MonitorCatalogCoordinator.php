<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service\Synchronization;

use App\AirQualityFinder\Application\Contract\Adapter\ApiClientCatalogInterface;
use App\AirQualityFinder\Application\Contract\Adapter\TransactionManagerInterface;
use App\AirQualityFinder\Application\Contract\Service\MonitorCatalogCoordinatorInterface;
use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;
use App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\MonitoringCatalogItems;
use App\AirQualityFinder\Application\Exception\ApiClientException;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Application\Exception\MonitoringCatalogException;
use App\AirQualityFinder\Application\Service\Loader\ReferencePreloader;
use App\AirQualityFinder\Application\Service\Recorder\ImportProcessRecorder;
use App\AirQualityFinder\Application\Utilities\Date;
use App\AirQualityFinder\Domain\Exception\InvalidImportRunStateException;

final readonly class MonitorCatalogCoordinator implements MonitorCatalogCoordinatorInterface
{
    public function __construct(
        private ApiClientCatalogInterface $apiClientCatalog,
        private ReferencePreloader $preloader,
        private CitySynchronizer $citySynchronizer,
        private SamplingPointSynchronizer $samplingPointSynchronizer,
        private PollutantSynchronizer $pollutantSynchronizer,
        private ImportProcessRecorder $recorder,
        private TransactionManagerInterface $transactionManager,
    ) {
    }

    /**
     * @throws ApiClientException
     * @throws ApplicationException
     * @throws InvalidImportRunStateException
     */
    public function coordinate(ExecutionContext $context): int
    {
        $this->recorder->start($context->type, $context->operation);

        try {
            $catalog = $this->apiClientCatalog->fetch();
            $createdCount = $this->synchronizeCatalog($catalog);

            $this->recorder->complete($createdCount, Date::now());
        } catch (\Exception $exception) {
            $this->recorder->fail($exception->getMessage(), Date::now());

            throw MonitoringCatalogException::create(\sprintf('Monitoring catalog synchronization failed for import type: "%s", import operationL "%s".', $context->type->value, $context->operation->value), $exception);
        }

        return $createdCount;
    }

    /**
     * @throws ApplicationException
     */
    private function synchronizeCatalog(MonitoringCatalogItems $catalogItems): int
    {
        [$existingCities, $existingPollutants, $samplingExternalIds] = $this->preloader->loadForDataSynchronization();

        $this->transactionManager->begin();

        try {
            $cityResult = $this->citySynchronizer->synchronize($existingCities, $catalogItems->cityItems);

            $count = $cityResult->createdCount;

            $count += $this->samplingPointSynchronizer->synchronize(
                $catalogItems->samplingPointItems,
                $cityResult,
                $samplingExternalIds
            );

            $count += $this->pollutantSynchronizer->synchronize($existingPollutants, $catalogItems->pollutantItems);

            $this->transactionManager->commit();
        } catch (\Exception $exception) {
            $this->transactionManager->rollback();

            throw $exception;
        }

        return $count;
    }
}
