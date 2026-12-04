<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service;

use App\AirQualityFinder\Application\Contract\Adapter\ApiClientCatalogInterface;
use App\AirQualityFinder\Application\Contract\Adapter\FlusherInterface;
use App\AirQualityFinder\Application\Contract\Adapter\TransactionManagerInterface;
use App\AirQualityFinder\Application\Contract\Service\MonitoringCatalogInterface;
use App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\MonitoringCatalogItems;
use App\AirQualityFinder\Application\Exception\ApiClientException;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Application\Exception\MonitoringCatalogException;
use App\AirQualityFinder\Application\Service\Synchronization\CitySynchronizer;
use App\AirQualityFinder\Application\Service\Synchronization\PollutantSynchronizer;
use App\AirQualityFinder\Application\Service\Synchronization\SamplingPointSynchronizer;
use App\AirQualityFinder\Application\Utilities\Date;
use App\AirQualityFinder\Domain\DTO\ImportRunMetadata;
use App\AirQualityFinder\Domain\Entity\ImportRun;
use App\AirQualityFinder\Domain\Enum\ImportOperation;
use App\AirQualityFinder\Domain\Enum\ImportType;

final readonly class MonitoringCatalog implements MonitoringCatalogInterface
{
    public function __construct(
        private ApiClientCatalogInterface $apiClientCatalog,
        private CitySynchronizer $citySynchronizer,
        private SamplingPointSynchronizer $samplingPointSynchronizer,
        private PollutantSynchronizer $pollutantSynchronizer,
        private FlusherInterface $flusher,
        private TransactionManagerInterface $transactionManager,
    ) {
    }

    /**
     * @throws ApiClientException
     * @throws ApplicationException
     */
    public function monitor(ImportType $importType): int
    {
        $importRun = $this->startImportRun($importType);

        try {
            $catalog = $this->apiClientCatalog->fetch();
            $createdCount = $this->synchronizeCatalog($catalog);
        } catch (\Exception $exception) {
            $importRun->fail($exception->getMessage(), Date::now());

            $this->flusher->flush();

            throw MonitoringCatalogException::create(\sprintf('Monitoring catalog synchronization failed for import type "%s".', $importType->value), $exception);
        }

        $importRun->complete($createdCount, Date::now());

        $this->flusher->flush();

        return $createdCount;
    }

    /**
     * @throws ApplicationException
     */
    private function startImportRun(ImportType $importType): ImportRun
    {
        $requestedTo = Date::now();

        $requestedFrom = $requestedTo->modify('-5 second');

        $metadata = ImportRunMetadata::create(
            type: $importType,
            operation: ImportOperation::REFERENCE_SYNC,
            requestedFrom: $requestedFrom,
            requestedTo: $requestedTo,
        );

        $importRun = ImportRun::start($metadata);

        $this->flusher->persist($importRun);
        $this->flusher->flush();

        return $importRun;
    }

    /**
     * @throws ApplicationException
     */
    private function synchronizeCatalog(MonitoringCatalogItems $catalogItems): int
    {
        $this->transactionManager->begin();

        try {
            $cityResult = $this->citySynchronizer->synchronize($catalogItems->cityItems);

            $count = $cityResult->createdCount;

            $count += $this->samplingPointSynchronizer->synchronize(
                $catalogItems->samplingPointItems,
                $cityResult
            );

            $count += $this->pollutantSynchronizer->synchronize($catalogItems->pollutantItems);

            $this->transactionManager->commit();
        } catch (\Exception $exception) {
            $this->transactionManager->rollback();

            throw $exception;
        }

        return $count;
    }
}
