<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Mapper;

use App\AirQualityFinder\Application\DTO\Result\ExistingPollutants;
use App\AirQualityFinder\Domain\Entity\Pollutant;
use App\AirQualityFinder\Domain\Enum\PollutantAbbreviation;

/**
 * @phpstan-type PollutantIdentifiers array{
 *     0: array<string, Pollutant>,
 *     1: array<non-empty-string, Pollutant>,
 *     2: array<value-of<PollutantAbbreviation>, Pollutant>
 * }
 */
final readonly class PollutantRepositoryMapper
{
    /**
     * @param list<Pollutant> $pollutants
     */
    public static function map(array $pollutants): ExistingPollutants
    {
        [$byId, $byExternalId, $byAbbreviation] = self::mapIdentifiers($pollutants);

        return ExistingPollutants::create(
            pollutants: $pollutants,
            byId: $byId,
            byExternalId: $byExternalId,
            byAbbreviation: $byAbbreviation
        );
    }

    /**
     * @param list<Pollutant> $pollutants
     *
     * @return PollutantIdentifiers
     */
    private static function mapIdentifiers(array $pollutants): array
    {
        $byId = [];
        $byExternalId = [];
        $byAbbreviation = [];

        foreach ($pollutants as $pollutant) {
            $byId[$pollutant->getId()->toString()] = $pollutant;
            $byExternalId[$pollutant->getExternalId()] = $pollutant;
            $byAbbreviation[$pollutant->getAbbreviation()->value] = $pollutant;
        }

        return [$byId, $byExternalId, $byAbbreviation];
    }
}
