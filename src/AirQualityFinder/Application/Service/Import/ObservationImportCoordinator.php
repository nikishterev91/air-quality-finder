<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service\Import;

use App\AirQualityFinder\Application\Contract\Adapter\PollutantRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Adapter\SamplingPointRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Service\ObservationImportCoordinatorInterface;
use App\AirQualityFinder\Application\Contract\Service\ObservationProviderInterface;
use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;
use App\AirQualityFinder\Application\DTO\Result\ExistingPollutants;
use App\AirQualityFinder\Application\DTO\Result\ExistingSamplingPoints;
use App\AirQualityFinder\Application\DTO\Result\SamplingPointReferences;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Application\Exception\DataSourceException;
use App\AirQualityFinder\Application\Service\Import\Provider\DailyObservationProvider;
use App\AirQualityFinder\Application\Service\Import\Provider\ExternalObservationProvider;
use App\AirQualityFinder\Domain\Enum\ImportOperation;
use App\AirQualityFinder\Domain\Exception\UnclassifiedMeasurementException;
use App\AirQualityFinder\Domain\Exception\UnsupportedMeasurementUnitException;

/**
 * @phpstan-type PreloadedReferenceData array{
 *     0: SamplingPointReferences,
 *     1: ExistingSamplingPoints,
 *     2: ExistingPollutants
 * }
 */
final readonly class ObservationImportCoordinator implements ObservationImportCoordinatorInterface
{
    public function __construct(
        private DailyObservationProvider $dailyObservationProvider,
        private ExternalObservationProvider $externalObservationProvider,
        private ObservationImporter $importer,
        private ObservationRetrievalCriteriaDeterminer $determiner,
        private SamplingPointRepositoryInterface $samplingPointRepository,
        private PollutantRepositoryInterface $pollutantRepository,
    ) {
    }

    /**
     * @throws ApplicationException
     * @throws DataSourceException
     * @throws UnsupportedMeasurementUnitException
     * @throws UnclassifiedMeasurementException
     */
    public function coordinate(ExecutionContext $context): int
    {
        [$references, $samplingPoints, $pollutants] = $this->preloadReferenceData();

        $criteria = $this->determiner->determineRetrievalCriteria($context, $pollutants, $references);

        return $this->importer->import(
            context: $context,
            criteria: $criteria,
            pollutants: $pollutants,
            samplingPoints: $samplingPoints,
            provider: $this->getProvider($context->operation),
        );
    }

    /**
     * @return PreloadedReferenceData
     */
    private function preloadReferenceData(): array
    {
        $pollutants = $this->pollutantRepository->fetchAll();
        $references = $this->samplingPointRepository->getReferenceData();
        $samplingPoints = $this->samplingPointRepository->findByReference($references);

        return [$references, $samplingPoints, $pollutants];
    }

    private function getProvider(ImportOperation $operation): ObservationProviderInterface
    {
        return match ($operation) {
            ImportOperation::DAILY_IMPORT, ImportOperation::HOURLY_IMPORT => $this->externalObservationProvider,
            default => $this->dailyObservationProvider,
        };
    }
}
