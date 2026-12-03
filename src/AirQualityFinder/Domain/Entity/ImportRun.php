<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Entity;

use App\AirQualityFinder\Domain\DTO\ImportRunMetadata;
use App\AirQualityFinder\Domain\Enum\ImportOperation;
use App\AirQualityFinder\Domain\Enum\ImportStatus;
use App\AirQualityFinder\Domain\Enum\ImportType;
use App\AirQualityFinder\Domain\Enum\TemporalGranularity;
use App\AirQualityFinder\Domain\Exception\InvalidImportRunStateException;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

#[ORM\Entity]
#[ORM\Table(name: 'import_runs')]
#[ORM\Index(name: 'idx_import_runs_operation_status_requested_to', columns: ['operation', 'status', 'requested_to'], options: ['sort' => ['requested_to' => 'DESC']])]
final class ImportRun
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    #[ORM\GeneratedValue(strategy: 'NONE')]
    private UuidInterface $id;

    #[ORM\Column(length: 10, nullable: true, enumType: TemporalGranularity::class)]
    private ?TemporalGranularity $granularity;

    #[ORM\Column(length: 10, enumType: ImportStatus::class)]
    private ImportStatus $status;

    #[ORM\Column(length: 20, enumType: ImportType::class)]
    private ImportType $type;

    #[ORM\Column(length: 30, enumType: ImportOperation::class)]
    private ImportOperation $operation;

    #[ORM\Column(options: ['default' => 0])]
    private int $recordsProcessed = 0;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $requestedFrom;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $requestedTo;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $startedAt;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $finishedAt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $errorMessage = null;

    /**
     * @throws InvalidImportRunStateException
     */
    private function __construct(
        ImportType $type,
        ImportOperation $operation,
        ?TemporalGranularity $granularity,
        \DateTimeImmutable $requestedFrom,
        \DateTimeImmutable $requestedTo,
        \DateTimeImmutable $startedAt,
    ) {
        if ($requestedFrom <= $requestedTo) {
            throw InvalidImportRunStateException::invalidPeriod($type, $operation, $requestedFrom, $requestedTo);
        }

        $this->id = Uuid::uuid7();

        $this->granularity = $granularity;
        $this->status = ImportStatus::RUNNING;
        $this->type = $type;
        $this->operation = $operation;
        $this->requestedFrom = $requestedFrom;
        $this->requestedTo = $requestedTo;
        $this->startedAt = $startedAt;
    }

    /**
     * @throws InvalidImportRunStateException
     */
    public static function start(ImportRunMetadata $metadata): self
    {
        return new self(
            type: $metadata->type,
            operation: $metadata->operation,
            granularity: $metadata->granularity,
            requestedFrom: $metadata->requestedFrom,
            requestedTo: $metadata->requestedTo,
            startedAt: $metadata->startedAt,
        );
    }

    /**
     * @throws InvalidImportRunStateException
     */
    public function complete(int $recordsProcessed, \DateTimeImmutable $finishedAt): void
    {
        if (ImportStatus::RUNNING !== $this->status) {
            throw InvalidImportRunStateException::notRunning($this->type, $this->operation, 'complete', $this->status);
        }

        if ($recordsProcessed < 0) {
            throw InvalidImportRunStateException::negativeRecordsProcessed($this->type, $this->operation, $recordsProcessed);
        }

        $this->recordsProcessed = $recordsProcessed;
        $this->finishedAt = $finishedAt;
        $this->status = ImportStatus::COMPLETED;
    }

    /**
     * @param non-empty-string $errorMessage
     *
     * @throws InvalidImportRunStateException
     */
    public function fail(string $errorMessage, \DateTimeImmutable $finishedAt): void
    {
        if (ImportStatus::RUNNING !== $this->status) {
            throw InvalidImportRunStateException::notRunning($this->type, $this->operation, 'fail', $this->status);
        }

        $this->errorMessage = $errorMessage;
        $this->finishedAt = $finishedAt;
        $this->status = ImportStatus::FAILED;
    }

    public function getId(): UuidInterface
    {
        return $this->id;
    }
}
