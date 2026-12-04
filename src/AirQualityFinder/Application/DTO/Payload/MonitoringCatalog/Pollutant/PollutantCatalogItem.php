<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Payload\MonitoringCatalog\Pollutant;

use App\AirQualityFinder\Domain\Enum\PollutantAbbreviation;

final readonly class PollutantCatalogItem
{
    /**
     * @param non-empty-string $externalId
     */
    private function __construct(
        public string $externalId,
        public PollutantAbbreviation $abbreviation,
    ) {
    }

    /**
     * @param non-empty-string $externalId
     */
    public static function create(string $externalId, PollutantAbbreviation $abbreviation): self
    {
        return new self($externalId, $abbreviation);
    }
}
