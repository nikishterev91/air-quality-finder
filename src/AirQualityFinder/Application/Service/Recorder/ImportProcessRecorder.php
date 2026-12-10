<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service\Recorder;

use App\AirQualityFinder\Application\Contract\Adapter\FlusherInterface;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Application\Exception\ImportRunningException;
use App\AirQualityFinder\Domain\DTO\ImportRunMetadata;
use App\AirQualityFinder\Domain\Entity\ImportRun;
use App\AirQualityFinder\Domain\Enum\ImportOperation;
use App\AirQualityFinder\Domain\Enum\ImportType;
use App\AirQualityFinder\Domain\Enum\TemporalGranularity;
use App\AirQualityFinder\Domain\Exception\InvalidImportRunStateException;

final class ImportProcessRecorder
{
    private ?ImportRun $importRun = null;

    public function __construct(
        private readonly FlusherInterface $flusher,
    ) {
    }

    /**
     * @throws ApplicationException
     */
    public function start(
        ImportType $type,
        ImportOperation $operation,
        ?TemporalGranularity $granularity = null,
        ?\DateTimeImmutable $requestedFrom = null,
        ?\DateTimeImmutable $requestedTo = null,
    ): void {
        $metadata = ImportRunMetadata::create(
            type: $type,
            operation: $operation,
            requestedFrom: $requestedFrom,
            requestedTo: $requestedTo,
            granularity: $granularity
        );

        $importRun = ImportRun::start($metadata);

        $this->flusher->persist($importRun);
        $this->flusher->flush();

        $this->importRun = $importRun;
    }

    /**
     * @throws ApplicationException
     * @throws InvalidImportRunStateException
     */
    public function fail(string $errorMessage, \DateTimeImmutable $finishedAt): void
    {
        if (null === $this->importRun) {
            throw ImportRunningException::create('Cannot mark the import as failed because no import run has been started.');
        }

        $this->importRun->fail($errorMessage, $finishedAt);

        $this->flusher->flush();
    }

    /**
     * @throws ApplicationException
     * @throws InvalidImportRunStateException
     */
    public function complete(int $recordsProcessed, \DateTimeImmutable $finishedAt): void
    {
        if (null === $this->importRun) {
            throw ImportRunningException::create('Cannot mark the import as completed because no import run has been started.');
        }

        $this->importRun->complete($recordsProcessed, $finishedAt);

        $this->flusher->flush();
    }
}
