<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Entity;

use App\AirQualityFinder\Domain\DTO\ImportRunMetadata;
use App\AirQualityFinder\Domain\Enum\ImportOperation;
use App\AirQualityFinder\Domain\Enum\ImportStatus;
use App\AirQualityFinder\Domain\Enum\ImportType;
use App\AirQualityFinder\Domain\Enum\TemporalGranularity;
use App\AirQualityFinder\Domain\Exception\ImportRunNotRunningException;
use App\AirQualityFinder\Domain\Exception\InvalidObservationCountException;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

#[ORM\Entity]
final class ImportRun
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    #[ORM\GeneratedValue(strategy: 'NONE')]
    private UuidInterface $id;

    #[ORM\Column(nullable: true, enumType: TemporalGranularity::class)]
    private ?TemporalGranularity $granularity;

    #[ORM\Column(enumType: ImportStatus::class)]
    private ImportStatus $status;

    #[ORM\Column(enumType: ImportType::class)]
    private ImportType $type;

    #[ORM\Column(enumType: ImportOperation::class)]
    private ImportOperation $operation;

    #[ORM\Column(options: ['default' => 0])]
    private int $recordsProcessed = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $requestedFrom;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $requestedTo;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $startedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $finishedAt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $errorMessage = null;

    private function __construct(ImportRunMetadata $metadata)
    {
        $this->id = Uuid::uuid7();

        $this->granularity = $metadata->granularity;
        $this->status = ImportStatus::RUNNING;
        $this->type = $metadata->type;
        $this->operation = $metadata->operation;
        $this->requestedFrom = $metadata->requestedFrom;
        $this->requestedTo = $metadata->requestedTo;
        $this->startedAt = $metadata->startedAt;
    }

    public static function start(ImportRunMetadata $metadata): self
    {
        return new self($metadata);
    }

    public function complete(int $recordsProcessed, \DateTimeImmutable $finishedAt): void
    {
        if (ImportStatus::RUNNING !== $this->status) {
            throw new ImportRunNotRunningException('Only a running import can be completed.');
        }

        if ($recordsProcessed < 0) {
            throw new InvalidObservationCountException('Record count cannot be negative.');
        }

        $this->recordsProcessed = $recordsProcessed;
        $this->finishedAt = $finishedAt;
        $this->status = ImportStatus::COMPLETED;
    }

    /**
     * @param non-empty-string $errorMessage
     */
    public function fail(string $errorMessage, \DateTimeImmutable $finishedAt): void
    {
        if (ImportStatus::RUNNING !== $this->status) {
            throw new ImportRunNotRunningException('Only a running import can be failed.');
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
