<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service\Loader;

use App\AirQualityFinder\Application\Contract\Adapter\CityRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Adapter\PollutantRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Adapter\SamplingPointRepositoryInterface;
use App\AirQualityFinder\Application\DTO\Result\ExistingCities;
use App\AirQualityFinder\Application\DTO\Result\ExistingPollutants;
use App\AirQualityFinder\Application\DTO\Result\ExistingSamplingPoints;
use App\AirQualityFinder\Application\DTO\Result\SamplingPointReferences;

/**
 * @phpstan-type ReferenceData array{
 *     0: SamplingPointReferences,
 *     1: ExistingSamplingPoints,
 *     2: ExistingPollutants
 * }
 * @phpstan-type AggregationalData array{
 *      0: ExistingCities,
 *      1: ExistingPollutants
 * }
 * @phpstan-type DataSynchronization array{
 *       0: ExistingCities,
 *       1: ExistingPollutants,
 *       2: list<non-empty-string>
 *  }
 */
final readonly class ReferencePreloader
{
    public function __construct(
        private CityRepositoryInterface $cityRepository,
        private PollutantRepositoryInterface $pollutantRepository,
        private SamplingPointRepositoryInterface $samplingPointRepository,
    ) {
    }

    /**
     * @return ReferenceData
     */
    public function loadReferenceData(): array
    {
        $pollutants = $this->pollutantRepository->fetchAll();
        $references = $this->samplingPointRepository->getReferenceData();
        $samplingPoints = $this->samplingPointRepository->findByReference($references);

        return [$references, $samplingPoints, $pollutants];
    }

    /**
     * @return AggregationalData
     */
    public function loadForAggregation(): array
    {
        $cities = $this->cityRepository->fetchAll();
        $pollutants = $this->pollutantRepository->fetchAll();

        return [$cities, $pollutants];
    }

    /**
     * @return DataSynchronization
     */
    public function loadForDataSynchronization(): array
    {
        $cities = $this->cityRepository->fetchAll();
        $pollutants = $this->pollutantRepository->fetchAll();
        $externalIds = $this->samplingPointRepository->findAllExternalIds();

        return [$cities, $pollutants, $externalIds];
    }
}
