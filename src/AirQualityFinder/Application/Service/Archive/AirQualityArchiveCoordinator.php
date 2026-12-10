<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service\Archive;

use App\AirQualityFinder\Application\Contract\Adapter\ArchiveInterface;
use App\AirQualityFinder\Application\Contract\Adapter\AverageCityAirQualityRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Adapter\MeasurementRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Adapter\TransactionManagerInterface;
use App\AirQualityFinder\Application\Contract\Service\AirQualityArchiveCoordinatorInterface;
use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Application\Exception\ArchivingException;
use App\AirQualityFinder\Application\Service\Recorder\ImportProcessRecorder;
use App\AirQualityFinder\Application\Utilities\Date;

final readonly class AirQualityArchiveCoordinator implements AirQualityArchiveCoordinatorInterface
{
    private const int CUTOFF_PERIOD = 36;

    public function __construct(
        private ImportProcessRecorder $recorder,
        private TransactionManagerInterface $transactionManager,
        private ArchiveInterface $archive,
        private MeasurementRepositoryInterface $measurementRepository,
        private AverageCityAirQualityRepositoryInterface $averageCityAirQualityRepository,
    ) {
    }

    /**
     * @throws ApplicationException
     * @throws ArchivingException
     */
    public function coordinate(ExecutionContext $context): int
    {
        $now = Date::now();
        $cutoff = $now->subMonths(self::CUTOFF_PERIOD);

        $this->recorder->start(
            type: $context->type,
            operation: $context->operation,
            requestedFrom: $now,
            requestedTo: $cutoff,
        );

        $archivedMeasurements = $this->archive->archiveMeasurements($cutoff);

        $archivedAverages = $this->archive->archiveAverages($cutoff);

        $this->transactionManager->begin();

        try {
            $deletedMeasurements = $this->measurementRepository->delete($archivedMeasurements, $cutoff);
            $deletedAverages = $this->averageCityAirQualityRepository->delete($archivedAverages, $cutoff);

            $archivedCount = $deletedMeasurements + $deletedAverages;
            $this->recorder->complete($archivedCount, Date::now());

            return $archivedCount;
        } catch (\Exception $exception) {
            $this->transactionManager->rollback();

            $this->recorder->fail($exception->getMessage(), Date::now());

            throw $exception;
        }
    }
}
