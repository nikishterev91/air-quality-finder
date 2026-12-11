<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Monitoring;

use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * @phpstan-type FreshnessStatus array{
 *     status: 'ok'|'stale',
 *     latest_measurement_at: ?string,
 *     latest_import_at: ?string,
 *     latest_average_at: ?string,
 *     latest_aggregation_at: ?string,
 *     measurement_age_seconds: ?int,
 *     import_age_seconds: ?int,
 *     average_age_seconds: ?int,
 *     aggregation_age_seconds: ?int,
 *     max_measurement_age_seconds: positive-int,
 *     max_import_age_seconds: positive-int
 * }
 */
final readonly class DataFreshness
{
    /** @var positive-int */
    private int $maxMeasurementAge;

    /** @var positive-int */
    private int $maxImportAge;

    public function __construct(
        private Connection $connection,
        #[Autowire('%env(int:DATA_FRESHNESS_MAX_AGE_SECONDS)%')]
        int $maxMeasurementAge,
        #[Autowire('%env(int:IMPORT_FRESHNESS_MAX_AGE_SECONDS)%')]
        int $maxImportAge,
    ) {
        if ($maxMeasurementAge <= 0 || $maxImportAge <= 0) {
            throw new \InvalidArgumentException('Freshness thresholds must be positive seconds.');
        }

        $this->maxMeasurementAge = $maxMeasurementAge;
        $this->maxImportAge = $maxImportAge;
    }

    /** @return FreshnessStatus */
    public function check(): array
    {
        // Future timestamps and derived measurements must not hide a stalled source.
        $measurement = $this->timestamp($this->connection->fetchOne(<<<'SQL'
            SELECT sampling_end FROM measurements
            WHERE granularity = 'hourly' AND source_derivation = 'reported'
                AND sampling_end <= CURRENT_TIMESTAMP
            ORDER BY sampling_start DESC LIMIT 1
            SQL));
        $import = $this->timestamp($this->connection->fetchOne(<<<'SQL'
            SELECT finished_at FROM import_runs
            WHERE operation = 'hourly_import' AND status = 'completed'
                AND finished_at <= CURRENT_TIMESTAMP
            ORDER BY finished_at DESC LIMIT 1
            SQL));
        $average = $this->timestamp($this->connection->fetchOne(<<<'SQL'
            SELECT MAX(measured_at) FROM city_air_quality_averages
            WHERE measured_at <= CURRENT_TIMESTAMP
            SQL));
        $aggregation = $this->timestamp($this->connection->fetchOne(<<<'SQL'
            SELECT MAX(finished_at) FROM import_runs
            WHERE operation = 'city_air_quality_aggregation' AND status = 'completed'
                AND finished_at <= CURRENT_TIMESTAMP
            SQL));

        $now = \time();
        $measurementAge = null === $measurement ? null : \max(0, $now - $measurement->getTimestamp());
        $importAge = null === $import ? null : \max(0, $now - $import->getTimestamp());
        $averageAge = null === $average ? null : \max(0, $now - $average->getTimestamp());
        $aggregationAge = null === $aggregation ? null : \max(0, $now - $aggregation->getTimestamp());
        $healthy = null !== $measurementAge && $measurementAge <= $this->maxMeasurementAge
            && null !== $importAge && $importAge <= $this->maxImportAge
            && null !== $averageAge && $averageAge <= $this->maxMeasurementAge
            && null !== $aggregationAge && $aggregationAge <= $this->maxImportAge;

        return [
            'status' => $healthy ? 'ok' : 'stale',
            'latest_measurement_at' => $measurement?->format(\DATE_ATOM),
            'latest_import_at' => $import?->format(\DATE_ATOM),
            'latest_average_at' => $average?->format(\DATE_ATOM),
            'latest_aggregation_at' => $aggregation?->format(\DATE_ATOM),
            'measurement_age_seconds' => $measurementAge,
            'import_age_seconds' => $importAge,
            'average_age_seconds' => $averageAge,
            'aggregation_age_seconds' => $aggregationAge,
            'max_measurement_age_seconds' => $this->maxMeasurementAge,
            'max_import_age_seconds' => $this->maxImportAge,
        ];
    }

    private function timestamp(mixed $value): ?\DateTimeImmutable
    {
        if (false === $value || null === $value) {
            return null;
        }

        if (!\is_string($value)) {
            throw new \UnexpectedValueException('The database returned an invalid monitoring timestamp.');
        }

        return new \DateTimeImmutable($value);
    }
}
