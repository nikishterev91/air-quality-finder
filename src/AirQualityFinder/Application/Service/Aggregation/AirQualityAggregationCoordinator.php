<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service\Aggregation;

use App\AirQualityFinder\Application\Contract\Service\AirQualityAggregationCoordinatorInterface;
use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;
use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Application\Exception\ExecutionRangeException;
use App\AirQualityFinder\Application\Exception\RequestedDateNotDefinedException;
use App\AirQualityFinder\Application\Service\ExecutionRange\ExecutionRangeResolver;
use App\AirQualityFinder\Application\Service\Loader\ReferencePreloader;

final readonly class AirQualityAggregationCoordinator implements AirQualityAggregationCoordinatorInterface
{
    public function __construct(
        private ExecutionRangeResolver $rangeProvider,
        private ReferencePreloader $preloader,
        private AirQualityAggregator $aggregator,
    ) {
    }

    /**
     * @throws ApplicationException
     * @throws RequestedDateNotDefinedException
     * @throws ExecutionRangeException
     */
    public function coordinate(ExecutionContext $context): int
    {
        [$samplingStart, $samplingEnd] = $this->rangeProvider->resolveAggregatedPeriod($context);

        [$cities, $pollutants] = $this->preloader->loadForAggregation();

        return $this->aggregator->aggregate(
            cities: $cities,
            pollutants: $pollutants,
            type: $context->type,
            samplingStart: $samplingStart,
            samplingEnd: $samplingEnd,
        );
    }
}
