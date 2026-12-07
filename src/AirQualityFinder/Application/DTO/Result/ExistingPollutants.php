<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Result;

use App\AirQualityFinder\Domain\Entity\Pollutant;
use App\AirQualityFinder\Domain\Enum\PollutantAbbreviation;

/**
 * @phpstan-type AbbreviationData array<value-of<PollutantAbbreviation>, Pollutant>
 * @phpstan-type ExternalIdData array<non-empty-string, Pollutant>
 * @phpstan-type AbbreviationExternalIdData array{
 *     0: AbbreviationData,
 *     1: ExternalIdData
 * }
 */
final readonly class ExistingPollutants
{
    /**
     * @param list<Pollutant>  $pollutants
     * @param AbbreviationData $byAbbreviation
     * @param ExternalIdData   $byExternalId
     */
    private function __construct(
        public array $pollutants,
        public array $byAbbreviation,
        public array $byExternalId,
    ) {
    }

    /**
     * @param list<Pollutant> $pollutants
     */
    public static function create(array $pollutants): self
    {
        [$byAbbreviation, $byExternalId] = self::byAbbreviationAndExternalId($pollutants);

        return new self($pollutants, $byAbbreviation, $byExternalId);
    }

    /**
     * @param list<Pollutant> $pollutants
     *
     * @return AbbreviationExternalIdData
     */
    private static function byAbbreviationAndExternalId(array $pollutants): array
    {
        $byAbbreviation = [];
        $byExternalId = [];

        foreach ($pollutants as $pollutant) {
            $byAbbreviation[$pollutant->getAbbreviation()->value] = $pollutant;
            $byExternalId[$pollutant->getExternalId()] = $pollutant;
        }

        /** @var ExternalIdData $byExternalId */
        return [$byAbbreviation, $byExternalId];
    }
}
