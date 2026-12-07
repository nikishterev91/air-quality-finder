<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\ValueObject;

use App\AirQualityFinder\Domain\Exception\InvalidConcentrationValueException;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Embeddable]
final readonly class Concentration
{
    #[ORM\Column(length: 16)]
    private string $unit;

    #[ORM\Column(type: Types::DECIMAL, precision: 22, scale: 18)]
    private string $value;

    /**
     * @param non-empty-string $unit
     * @param non-empty-string $value
     *
     * @phpstan-assert numeric-string $value
     *
     * @throws InvalidConcentrationValueException
     */
    public function __construct(string $unit, string $value)
    {
        if (!\is_numeric($value)) {
            throw new InvalidConcentrationValueException(\sprintf('Concentration value "%s" must be numeric.', $value));
        }

        $this->unit = $unit;
        $this->value = $value;
    }

    /**
     * @param non-empty-string $unit
     * @param non-empty-string $value
     */
    public static function create(string $unit, string $value): self
    {
        return new self($unit, $value);
    }

    /**
     * @return non-empty-string
     */
    public function getUnit(): string
    {
        return $this->unit;
    }

    /**
     * @return numeric-string
     */
    public function getValue(): string
    {
        return $this->value;
    }
}
