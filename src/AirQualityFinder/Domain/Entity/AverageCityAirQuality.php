<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Entity;

use App\AirQualityFinder\Domain\Enum\TemporalGranularity;
use App\AirQualityFinder\Domain\ValueObject\Concentration;
use App\AirQualityFinder\Domain\ValueObject\QualitativeCategory;
use App\AirQualityFinder\Domain\ValueObject\Source;
use Carbon\CarbonImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

#[ORM\Entity]
#[ORM\Table(name: 'city_air_quality_averages')]
#[ORM\UniqueConstraint(name: 'uniq_city_air_quality_averages_period', columns: ['city_id', 'measured_at'])]
final class AverageCityAirQuality
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    #[ORM\GeneratedValue(strategy: 'NONE')]
    private UuidInterface $id;

    #[ORM\ManyToOne(targetEntity: City::class)]
    #[ORM\JoinColumn(nullable: false)]
    private City $city;

    #[ORM\ManyToOne(targetEntity: Pollutant::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Pollutant $dominantPollutant;

    #[ORM\Embedded(Source::class)]
    private Source $source;

    #[ORM\Embedded(QualitativeCategory::class)]
    private QualitativeCategory $category;

    #[ORM\Embedded(Concentration::class)]
    private Concentration $averageConcentration;

    #[ORM\Column(length: 10, enumType: TemporalGranularity::class)]
    private TemporalGranularity $granularity;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $measuredAt;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    private function __construct(
        City $city,
        Pollutant $dominantPollutant,
        Source $source,
        QualitativeCategory $qualitativeCategory,
        Concentration $averageConcentration,
        TemporalGranularity $temporalGranularity,
        \DateTimeImmutable $measuredAt,
    ) {
        $this->id = Uuid::uuid7();
        $this->createdAt = CarbonImmutable::now(
            timezone: new \DateTimeZone('UTC')
        );

        $this->city = $city;
        $this->dominantPollutant = $dominantPollutant;
        $this->source = $source;
        $this->category = $qualitativeCategory;
        $this->averageConcentration = $averageConcentration;
        $this->granularity = $temporalGranularity;
        $this->measuredAt = $measuredAt;
    }

    public static function create(
        City $city,
        Pollutant $dominantPollutant,
        Source $source,
        QualitativeCategory $qualitativeCategory,
        Concentration $averageConcentration,
        TemporalGranularity $temporalGranularity,
        \DateTimeImmutable $measuredAt,
    ): self {
        return new self(
            city: $city,
            dominantPollutant: $dominantPollutant,
            source: $source,
            qualitativeCategory: $qualitativeCategory,
            averageConcentration: $averageConcentration,
            temporalGranularity: $temporalGranularity,
            measuredAt: $measuredAt
        );
    }

    public function getId(): UuidInterface
    {
        return $this->id;
    }

    public function getCity(): City
    {
        return $this->city;
    }

    public function getDominantPollutant(): Pollutant
    {
        return $this->dominantPollutant;
    }

    public function getSource(): Source
    {
        return $this->source;
    }

    public function getQualitativeCategory(): QualitativeCategory
    {
        return $this->category;
    }

    public function getAverageConcentration(): Concentration
    {
        return $this->averageConcentration;
    }

    public function getGranularity(): TemporalGranularity
    {
        return $this->granularity;
    }

    public function getMeasuredAt(): \DateTimeImmutable
    {
        return $this->measuredAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
