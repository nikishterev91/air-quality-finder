<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Result;

use App\AirQualityFinder\Application\Exception\PollutantNotFoundException;
use App\AirQualityFinder\Domain\Entity\Pollutant;
use App\AirQualityFinder\Domain\Enum\PollutantAbbreviation;

final readonly class ExistingPollutants
{
    /**
     * @param list<Pollutant>                                   $pollutants
     * @param array<string, Pollutant>                          $byId
     * @param array<non-empty-string, Pollutant>                $byExternalId
     * @param array<value-of<PollutantAbbreviation>, Pollutant> $byAbbreviation
     */
    private function __construct(
        public array $pollutants,
        public array $byId,
        public array $byExternalId,
        public array $byAbbreviation,
    ) {
    }

    /**
     * @param list<Pollutant>                                   $pollutants
     * @param array<string, Pollutant>                          $byId
     * @param array<non-empty-string, Pollutant>                $byExternalId
     * @param array<value-of<PollutantAbbreviation>, Pollutant> $byAbbreviation
     */
    public static function create(
        array $pollutants,
        array $byId,
        array $byExternalId,
        array $byAbbreviation,
    ): self {
        return new self($pollutants, $byId, $byExternalId, $byAbbreviation);
    }

    /**
     * @throws PollutantNotFoundException
     */
    public function locate(string $identifier): Pollutant
    {
        return $this->byId[$identifier]
            ?? $this->byExternalId[$identifier]
            ?? $this->byAbbreviation[$identifier]
            ?? throw PollutantNotFoundException::create(\sprintf('Unable to locate pollutant using identifier "%s".', $identifier));
    }

    /**
     * @return list<non-empty-string>
     */
    public function getExternalIds(): array
    {
        return \array_keys($this->byExternalId);
    }
}
