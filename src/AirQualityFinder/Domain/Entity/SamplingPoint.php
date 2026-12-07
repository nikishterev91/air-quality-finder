<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Entity;

use Carbon\CarbonImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

#[ORM\Entity]
#[ORM\Table(name: 'sampling_points')]
#[ORM\Index(name: 'idx_sampling_points_city_id', columns: ['city_id'])]
#[ORM\UniqueConstraint(name: 'uniq_sampling_points_external_id', columns: ['external_id'])]
final class SamplingPoint
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    #[ORM\GeneratedValue(strategy: 'NONE')]
    private UuidInterface $id;

    #[ORM\Column(length: 255, unique: true)]
    private string $externalId;

    #[ORM\ManyToOne(targetEntity: City::class, inversedBy: 'samplingPoints')]
    #[ORM\JoinColumn(nullable: false)]
    private City $city;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /**
     * @param non-empty-string $externalId
     */
    private function __construct(string $externalId)
    {
        $this->id = Uuid::uuid7();
        $this->createdAt = CarbonImmutable::now(
            timezone: new \DateTimeZone('UTC')
        );

        $this->externalId = $externalId;
    }

    /**
     * @param non-empty-string $externalId
     */
    public static function create(string $externalId): self
    {
        return new self($externalId);
    }

    public function setCity(City $city): void
    {
        $this->city = $city;
    }

    public function getId(): UuidInterface
    {
        return $this->id;
    }

    public function getExternalId(): string
    {
        return $this->externalId;
    }
}
