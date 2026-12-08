<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Entity;

use App\AirQualityFinder\Domain\DTO\PollutantMetadata;
use App\AirQualityFinder\Domain\Enum\PollutantAbbreviation;
use Carbon\CarbonImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

#[ORM\Entity]
#[ORM\Table(name: 'pollutants')]
#[ORM\UniqueConstraint(name: 'uniq_pollutants_external_id', columns: ['external_id'])]
#[ORM\UniqueConstraint(name: 'uniq_pollutants_abbreviation', columns: ['abbreviation'])]
final class Pollutant
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    #[ORM\GeneratedValue(strategy: 'NONE')]
    private UuidInterface $id;

    /** @var non-empty-string */
    #[ORM\Column(length: 255, unique: true)]
    private string $externalId;

    #[ORM\Column(length: 255)]
    private string $scientificName;

    #[ORM\Column(length: 10, unique: true, enumType: PollutantAbbreviation::class)]
    private PollutantAbbreviation $abbreviation;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @param non-empty-string $externalId
     * @param non-empty-string $scientificName
     */
    private function __construct(
        string $externalId,
        string $scientificName,
        PollutantAbbreviation $abbreviation,
    ) {
        $this->id = Uuid::uuid7();
        $this->createdAt = CarbonImmutable::now(
            timezone: new \DateTimeZone('UTC')
        );

        $this->externalId = $externalId;
        $this->scientificName = $scientificName;
        $this->abbreviation = $abbreviation;
    }

    public static function create(PollutantMetadata $metadata): self
    {
        return new self(
            $metadata->externalId,
            $metadata->abbreviation->scientificName(),
            $metadata->abbreviation,
        );
    }

    public function getId(): UuidInterface
    {
        return $this->id;
    }

    public function getAbbreviation(): PollutantAbbreviation
    {
        return $this->abbreviation;
    }

    /**
     * @return non-empty-string
     */
    public function getExternalId(): string
    {
        return $this->externalId;
    }

    /**
     * @param non-empty-string $externalId
     */
    public function setExternalId(string $externalId): void
    {
        $this->externalId = $externalId;
        $this->updatedAt = CarbonImmutable::now(
            timezone: new \DateTimeZone('UTC')
        );
    }
}
