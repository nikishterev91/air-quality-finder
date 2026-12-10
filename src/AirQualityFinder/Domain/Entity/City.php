<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Entity;

use Carbon\CarbonImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

#[ORM\Entity]
#[ORM\Table(name: 'cities')]
#[ORM\UniqueConstraint(name: 'uniq_cities_name', columns: ['name'])]
final class City
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    #[ORM\GeneratedValue(strategy: 'NONE')]
    private UuidInterface $id;

    #[ORM\Column(length: 255, unique: true)]
    private string $name;

    /**
     * @var Collection<int, SamplingPoint>
     */
    #[ORM\OneToMany(targetEntity: SamplingPoint::class, mappedBy: 'city')]
    private Collection $samplingPoints;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @param non-empty-string $name
     */
    private function __construct(string $name)
    {
        $this->id = Uuid::uuid7();
        $this->createdAt = CarbonImmutable::now(
            timezone: new \DateTimeZone('UTC')
        );

        $this->name = $name;
        $this->samplingPoints = new ArrayCollection();
    }

    /**
     * @param non-empty-string $name
     */
    public static function create(string $name): self
    {
        return new self($name);
    }

    public function getId(): UuidInterface
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function addSamplingPoint(SamplingPoint $samplingPoint): void
    {
        if ($this->samplingPoints->contains($samplingPoint)) {
            return;
        }

        $this->samplingPoints->add($samplingPoint);
        $samplingPoint->setCity($this);

        $this->updatedAt = CarbonImmutable::now(
            timezone: new \DateTimeZone('UTC')
        );
    }
}
