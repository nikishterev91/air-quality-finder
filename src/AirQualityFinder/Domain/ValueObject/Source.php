<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\ValueObject;

use App\AirQualityFinder\Domain\Enum\Derivation;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Embeddable]
final readonly class Source
{
    #[ORM\Column(length: 255)]
    private string $origin;

    #[ORM\Column(length: 10, enumType: Derivation::class)]
    private Derivation $derivation;

    /**
     * @param non-empty-string $origin
     */
    private function __construct(
        string $origin,
        Derivation $derivation,
    ) {
        $this->origin = $origin;
        $this->derivation = $derivation;
    }

    /**
     * @param non-empty-string $origin
     */
    public static function create(string $origin, Derivation $derivation): self
    {
        return new self($origin, $derivation);
    }

    public function getOrigin(): string
    {
        return $this->origin;
    }

    public function getDerivation(): Derivation
    {
        return $this->derivation;
    }
}
