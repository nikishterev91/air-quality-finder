<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Entity;

use App\AirQualityFinder\Domain\DTO\MeasurementMetadata;
use App\AirQualityFinder\Domain\Enum\TemporalGranularity;
use App\AirQualityFinder\Domain\Enum\ValidityStatus;
use App\AirQualityFinder\Domain\ValueObject\Concentration;
use App\AirQualityFinder\Domain\ValueObject\QualitativeCategory;
use App\AirQualityFinder\Domain\ValueObject\Source;
use Carbon\CarbonImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

#[ORM\Entity]
#[ORM\Table(name: 'measurements')]
#[ORM\Index(name: 'idx_measurements_granularity_period_start', columns: ['granularity', 'sampling_start'])]
#[ORM\UniqueConstraint(name: 'uniq_measurements_sampling_point_pollutant_period', columns: ['sampling_point_id', 'pollutant_id', 'granularity', 'source_derivation', 'sampling_start', 'sampling_end'])]
final class Measurement
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    #[ORM\GeneratedValue(strategy: 'NONE')]
    private UuidInterface $id;

    #[ORM\Embedded(Concentration::class)]
    private Concentration $concentration;

    #[ORM\Column(length: 10, enumType: TemporalGranularity::class)]
    private TemporalGranularity $granularity;

    #[ORM\Column(length: 22, enumType: ValidityStatus::class)]
    private ValidityStatus $status;

    #[ORM\Embedded(Source::class)]
    private Source $source;

    #[ORM\Embedded(QualitativeCategory::class)]
    private QualitativeCategory $category;

    #[ORM\ManyToOne(targetEntity: SamplingPoint::class)]
    #[ORM\JoinColumn(nullable: false)]
    private SamplingPoint $samplingPoint;

    #[ORM\ManyToOne(targetEntity: Pollutant::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Pollutant $pollutant;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $samplingStart;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $samplingEnd;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    private function __construct(
        SamplingPoint $samplingPoint,
        Pollutant $pollutant,
        QualitativeCategory $category,
        Concentration $concentration,
        Source $source,
        TemporalGranularity $granularity,
        ValidityStatus $status,
        \DateTimeImmutable $samplingStart,
        \DateTimeImmutable $samplingEnd,
    ) {
        $this->id = Uuid::uuid7();
        $this->createdAt = CarbonImmutable::now(
            timezone: new \DateTimeZone('UTC')
        );

        $this->samplingPoint = $samplingPoint;
        $this->pollutant = $pollutant;
        $this->category = $category;
        $this->concentration = $concentration;
        $this->source = $source;
        $this->granularity = $granularity;
        $this->status = $status;
        $this->samplingStart = $samplingStart;
        $this->samplingEnd = $samplingEnd;
    }

    public static function create(
        SamplingPoint $samplingPoint,
        Pollutant $pollutant,
        QualitativeCategory $category,
        MeasurementMetadata $metadata,
    ): self {
        return new self(
            samplingPoint: $samplingPoint,
            pollutant: $pollutant,
            category: $category,
            concentration: $metadata->concentration,
            source: $metadata->source,
            granularity: $metadata->granularity,
            status: $metadata->status,
            samplingStart: $metadata->samplingStart,
            samplingEnd: $metadata->samplingEnd,
        );
    }

    public function getId(): UuidInterface
    {
        return $this->id;
    }

    public function getConcentration(): Concentration
    {
        return $this->concentration;
    }

    public function getGranularity(): TemporalGranularity
    {
        return $this->granularity;
    }

    public function getStatus(): ValidityStatus
    {
        return $this->status;
    }

    public function getSource(): Source
    {
        return $this->source;
    }

    public function getQualitativeCategory(): QualitativeCategory
    {
        return $this->category;
    }

    public function getPollutant(): Pollutant
    {
        return $this->pollutant;
    }

    public function getSamplingPoint(): SamplingPoint
    {
        return $this->samplingPoint;
    }

    public function getSamplingStart(): \DateTimeImmutable
    {
        return $this->samplingStart;
    }

    public function getSamplingEnd(): \DateTimeImmutable
    {
        return $this->samplingEnd;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
