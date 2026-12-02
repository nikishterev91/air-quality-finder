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
    private QualitativeCategory $qualitativeCategory;

    #[ORM\Embedded(Concentration::class)]
    private Concentration $averageConcentration;

    #[ORM\Column(enumType: TemporalGranularity::class)]
    private TemporalGranularity $temporalGranularity;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $measuredAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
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
        $this->qualitativeCategory = $qualitativeCategory;
        $this->averageConcentration = $averageConcentration;
        $this->temporalGranularity = $temporalGranularity;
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
}
