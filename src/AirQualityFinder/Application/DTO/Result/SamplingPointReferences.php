<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Result;

use Ramsey\Uuid\UuidInterface;

final readonly class SamplingPointReferences
{
    /**
     * @param list<SamplingPointReference> $references
     */
    private function __construct(public array $references)
    {
    }

    /**
     * @param list<SamplingPointReference> $references
     */
    public static function create(array $references): self
    {
        return new self($references);
    }

    /**
     * @return list<non-empty-string>
     */
    public function getUniqueCityNames(): array
    {
        $cityNames = \array_map(
            static fn (SamplingPointReference $reference): string => $reference->cityName,
            $this->references
        );

        return \array_values(
            \array_unique($cityNames)
        );
    }

    /**
     * @return list<non-empty-string>
     */
    public function getSamplingPointExternalIds(): array
    {
        return \array_map(
            static fn (SamplingPointReference $reference): string => $reference->externalId,
            $this->references
        );
    }

    /**
     * @return list<UuidInterface>
     */
    public function getIds(): array
    {
        return \array_map(
            static fn (SamplingPointReference $reference): UuidInterface => $reference->samplingPointId,
            $this->references
        );
    }
}
