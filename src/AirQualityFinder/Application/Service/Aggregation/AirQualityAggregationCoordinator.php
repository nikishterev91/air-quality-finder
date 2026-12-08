<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service\Aggregation;

use App\AirQualityFinder\Application\Contract\Adapter\CityRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Adapter\ImportRunRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Adapter\PollutantRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Service\AirQualityAggregationCoordinatorInterface;
use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;
use App\AirQualityFinder\Application\Exception\AirQualityAggregationException;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Application\Exception\RequestedDateNotDefinedException;
use App\AirQualityFinder\Application\Utilities\Date;
use App\AirQualityFinder\Domain\Enum\ImportStatus;
use App\AirQualityFinder\Domain\Enum\ImportType;

/**
 * @phpstan-type SamplingPeriod array{
 *     0: \DateTimeImmutable,
 *     1: \DateTimeImmutable
 * }
 */
final readonly class AirQualityAggregationCoordinator implements AirQualityAggregationCoordinatorInterface
{
    public function __construct(
        private ImportRunRepositoryInterface $importRunRepository,
        private CityRepositoryInterface $cityRepository,
        private PollutantRepositoryInterface $pollutantRepository,
        private AirQualityAggregator $aggregator,
    ) {
    }

    /**
     * @throws ApplicationException
     * @throws RequestedDateNotDefinedException
     * @throws AirQualityAggregationException
     */
    public function coordinate(ExecutionContext $context): int
    {
        [$samplingStart, $samplingEnd] = $this->getSamplingPeriod($context);

        $cities = $this->cityRepository->fetchAll();
        $pollutants = $this->pollutantRepository->fetchAll();

        return $this->aggregator->aggregate(
            cities: $cities,
            pollutants: $pollutants,
            type: $context->type,
            samplingStart: $samplingStart,
            samplingEnd: $samplingEnd,
        );
    }

    /**
     * @return SamplingPeriod
     *
     * @throws RequestedDateNotDefinedException
     * @throws AirQualityAggregationException
     */
    private function getSamplingPeriod(ExecutionContext $context): array
    {
        if (ImportType::HISTORICAL_BACKFILL === $context->type) {
            return [$context->getPeriodStart(), $context->getPeriodEnd()];
        }

        $latestDate = $this->importRunRepository->findLatestByCriteria(
            $context->operation,
            ImportStatus::COMPLETED,
        );

        if (null === $latestDate) {
            throw AirQualityAggregationException::create(\sprintf('Unable to determine the sampling period: no completed import run found for operation "%s".', $context->operation->value));
        }

        return [$latestDate, Date::now()];
    }
}
