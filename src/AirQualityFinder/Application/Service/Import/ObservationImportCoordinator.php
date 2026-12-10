<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service\Import;

use App\AirQualityFinder\Application\Contract\Service\ObservationImportCoordinatorInterface;
use App\AirQualityFinder\Application\Contract\Service\ObservationProviderInterface;
use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Application\Exception\DataSourceException;
use App\AirQualityFinder\Application\Service\Import\Provider\DailyObservationProvider;
use App\AirQualityFinder\Application\Service\Import\Provider\ExternalObservationProvider;
use App\AirQualityFinder\Application\Service\Loader\ReferencePreloader;
use App\AirQualityFinder\Domain\Enum\ImportOperation;
use App\AirQualityFinder\Domain\Exception\InvalidConcentrationValueException;
use App\AirQualityFinder\Domain\Exception\UnclassifiedMeasurementException;
use App\AirQualityFinder\Domain\Exception\UnsupportedMeasurementUnitException;

final readonly class ObservationImportCoordinator implements ObservationImportCoordinatorInterface
{
    public function __construct(
        private ReferencePreloader $preloader,
        private DailyObservationProvider $dailyObservationProvider,
        private ExternalObservationProvider $externalObservationProvider,
        private ObservationImporter $importer,
        private ObservationRetrievalCriteriaDeterminer $determiner,
    ) {
    }

    /**
     * @throws ApplicationException
     * @throws DataSourceException
     * @throws InvalidConcentrationValueException
     * @throws UnsupportedMeasurementUnitException
     * @throws UnclassifiedMeasurementException
     */
    public function coordinate(ExecutionContext $context): int
    {
        [$references, $samplingPoints, $pollutants] = $this->preloader->loadReferenceData();

        $criteria = $this->determiner->determineRetrievalCriteria($context, $pollutants, $references);

        return $this->importer->import(
            context: $context,
            criteria: $criteria,
            pollutants: $pollutants,
            samplingPoints: $samplingPoints,
            provider: $this->getProvider($context->operation),
        );
    }

    private function getProvider(ImportOperation $operation): ObservationProviderInterface
    {
        return match ($operation) {
            ImportOperation::DAILY_IMPORT, ImportOperation::HOURLY_IMPORT => $this->externalObservationProvider,
            default => $this->dailyObservationProvider,
        };
    }
}
