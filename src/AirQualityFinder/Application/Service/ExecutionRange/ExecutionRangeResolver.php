<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Service\ExecutionRange;

use App\AirQualityFinder\Application\Contract\Adapter\AverageCityAirQualityRepositoryInterface;
use App\AirQualityFinder\Application\Contract\Adapter\ImportRunRepositoryInterface;
use App\AirQualityFinder\Application\DTO\Input\ExecutionContext;
use App\AirQualityFinder\Application\Exception\DatabaseAccessRepositoryException;
use App\AirQualityFinder\Application\Exception\ExecutionRangeException;
use App\AirQualityFinder\Application\Exception\RequestedDateNotDefinedException;
use App\AirQualityFinder\Application\Utilities\Date;
use App\AirQualityFinder\Domain\Enum\ImportStatus;
use App\AirQualityFinder\Domain\Enum\ImportType;

/**
 * @phpstan-type SamplingPeriod array{
 *      0: \DateTimeImmutable,
 *      1: \DateTimeImmutable
 * }
 * @phpstan-type ArchivingPeriod array{
 *       0: \DateTimeImmutable,
 *       1: string
 * }
 * @phpstan-type AggregationPeriod array{
 *       0: \DateTimeImmutable,
 *       1: \DateTimeImmutable
 * }
 */
final readonly class ExecutionRangeResolver
{
    private const int ARCHIVING_PERIOD = 36;

    public function __construct(
        private ImportRunRepositoryInterface $importRunRepository,
        private AverageCityAirQualityRepositoryInterface $averageCityAirQualityRepository,
    ) {
    }

    /**
     * @return SamplingPeriod
     *
     * @throws RequestedDateNotDefinedException
     * @throws ExecutionRangeException
     */
    public function resolveSamplingPeriod(ExecutionContext $context): array
    {
        if (ImportType::HISTORICAL_BACKFILL === $context->type) {
            return [$context->getPeriodStart(), $context->getPeriodEnd()];
        }

        $latestDate = $this->importRunRepository->findLatestByCriteria(
            $context->operation,
            ImportStatus::COMPLETED,
        );

        if (null === $latestDate) {
            throw ExecutionRangeException::create(\sprintf('Unable to determine the sampling period: no completed import run found for operation "%s".', $context->operation->value));
        }

        return [$latestDate, Date::now()];
    }

    /**
     * @return ArchivingPeriod
     */
    public function resolveArchivingPeriod(): array
    {
        $cutoff = Date::now()->subMonths(self::ARCHIVING_PERIOD);

        $converted = $cutoff
            ->setTimezone(new \DateTimeZone('UTC'))
            ->format('Y-m-d\TH:i:s.uP');

        return [$cutoff, $converted];
    }

    /**
     * @return AggregationPeriod
     *
     * @throws ExecutionRangeException
     * @throws DatabaseAccessRepositoryException
     * @throws RequestedDateNotDefinedException
     */
    public function resolveAggregatedPeriod(ExecutionContext $context): array
    {
        if (ImportType::HISTORICAL_BACKFILL === $context->type) {
            return [$context->getPeriodStart(), $context->getPeriodEnd()];
        }

        $latestDate = $this->averageCityAirQualityRepository->findLatestAggregationDate();

        if (null === $latestDate) {
            throw ExecutionRangeException::create('Unable to resolve the aggregation period: no aggregation data is available.');
        }

        // prevent overlap
        return [Date::parse($latestDate)->addHour(), Date::now()];
    }
}
