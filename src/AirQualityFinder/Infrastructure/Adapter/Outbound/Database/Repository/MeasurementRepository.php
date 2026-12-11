<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Repository;

use App\AirQualityFinder\Application\Contract\Adapter\MeasurementRepositoryInterface;
use App\AirQualityFinder\Application\DTO\Input\ObservationRetrievalCriteria;
use App\AirQualityFinder\Application\DTO\Payload\Observation;
use App\AirQualityFinder\Application\DTO\Result\DailyDominantPollutantConcentration;
use App\AirQualityFinder\Application\Exception\DatabaseAccessRepositoryException;
use App\AirQualityFinder\Domain\Entity\Measurement;
use App\AirQualityFinder\Domain\Enum\PollutantAbbreviation;
use App\AirQualityFinder\Domain\Enum\TemporalGranularity;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Mapper\MeasurementRepositoryMapper;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Types\Types;

/**
 * @phpstan-type ObservationRow array{
 *     sampling_point_id: non-empty-string,
 *     pollutant_id: non-empty-string,
 *     concentration_unit: non-empty-string,
 *     source_origin: non-empty-string,
 *     measurement_start_date: non-empty-string,
 *     max_concentration: numeric-string,
 * }
 * @phpstan-type DominantPollutantConcentrationRow array{
 *     city_name: non-empty-string,
 *     sampling_start: non-empty-string,
 *     pollutant_abbreviation: value-of<PollutantAbbreviation>,
 *     average_concentration: numeric-string,
 *     concentration_unit: non-empty-string,
 *     source_origin: non-empty-string,
 * }
 */
final readonly class MeasurementRepository implements MeasurementRepositoryInterface
{
    private const int MAX_BATCH_SIZE = 4_000;

    public function __construct(
        private Connection $connection,
    ) {
    }

    /**
     * @return \Generator<int, Observation>
     *
     * @throws DatabaseAccessRepositoryException
     */
    public function iterateMaximumDailyConcentrations(ObservationRetrievalCriteria $criteria): \Generator
    {
        try {
            $result = $this->connection->executeQuery(
                <<<'SQL'
                SELECT
                    m.sampling_point_id,
                    m.pollutant_id,
                    MAX(m.concentration_unit) as concentration_unit,
                    m.source_origin,
                   (m.sampling_start AT TIME ZONE 'UTC')::date AS measurement_start_date,
                   MAX(m.concentration_value) AS max_concentration
                FROM measurements m
                WHERE (m.sampling_start AT TIME ZONE 'UTC')::date >= :from
                    AND (m.sampling_start AT TIME ZONE 'UTC')::date < :to
                    AND m.granularity = :granularity
                GROUP BY
                    m.sampling_point_id,
                    m.pollutant_id,
                    m.source_origin,
                    (m.sampling_start AT TIME ZONE 'UTC')::date
            SQL,
                [
                    'from' => $criteria->requestedFrom,
                    'to' => $criteria->requestedTo,
                    'granularity' => TemporalGranularity::HOURLY->value,
                ],
                [
                    'from' => Types::DATETIME_IMMUTABLE,
                    'to' => Types::DATETIME_IMMUTABLE,
                    'granularity' => Types::STRING,
                ]
            );

            /** @var ObservationRow $row */
            foreach ($result->iterateAssociative() as $row) {
                yield MeasurementRepositoryMapper::mapMaximumDailyConcentrations($row);
            }
        } catch (Exception $exception) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to extract maximum concentration levels. Measurement repository exception occurred: %s', $exception->getMessage()), $exception);
        }
    }

    /**
     * @return \Generator<int, DailyDominantPollutantConcentration>
     *
     * @throws DatabaseAccessRepositoryException
     */
    public function iterateDailyDominantPollutantConcentrations(\DateTimeImmutable $samplingStart, \DateTimeImmutable $samplingEnd): \Generator
    {
        try {
            $result = $this->connection->executeQuery(
                <<<'SQL'
                WITH city_pollutant_daily AS (
                    SELECT
                        c.id AS city_id,
                        c.name AS city_name,
                        p.id AS pollutant_id,
                        p.abbreviation AS pollutant_abbreviation,
                        m.sampling_start AS sampling_start,
                        AVG(m.category_sub_index) AS average_sub_index,
                        AVG(m.concentration_value) AS average_concentration,
                        MAX(m.concentration_unit) AS concentration_unit,
                        MAX(m.source_origin) AS source_origin
                    FROM measurements m
                    INNER JOIN sampling_points sp
                        ON sp.id = m.sampling_point_id
                    INNER JOIN cities c
                        ON c.id = sp.city_id
                    INNER JOIN pollutants p
                        ON p.id = m.pollutant_id
                    WHERE m.granularity = :granularity
                        AND m.sampling_start >= :from
                        AND m.sampling_end < :to
                    GROUP BY
                        c.id,
                        p.id,
                        m.sampling_start
                ),
                ranked AS (
                    SELECT
                        *,
                        ROW_NUMBER() OVER (
                            PARTITION BY city_id, sampling_start
                            ORDER BY
                            average_sub_index DESC,
                                CASE pollutant_abbreviation
                                    WHEN :pm25 THEN 1
                                    WHEN :no2 THEN 2
                                    WHEN :o3 THEN 3
                                    ELSE 4
                                END ASC
                            ) AS ranking
                            FROM city_pollutant_daily
                )
                SELECT
                    city_name,
                    sampling_start,
                    pollutant_abbreviation,
                    average_concentration,
                    concentration_unit,
                    source_origin
                FROM ranked
                WHERE ranking = 1;
            SQL,
                [
                    'pm25' => PollutantAbbreviation::PM25->value,
                    'no2' => PollutantAbbreviation::NO2->value,
                    'o3' => PollutantAbbreviation::O3->value,
                    'from' => $samplingStart,
                    'to' => $samplingEnd,
                    'granularity' => TemporalGranularity::DAILY->value,
                ],
                [
                    'pm25' => Types::STRING,
                    'no2' => Types::STRING,
                    'o3' => Types::STRING,
                    'from' => Types::DATETIME_IMMUTABLE,
                    'to' => Types::DATETIME_IMMUTABLE,
                    'granularity' => Types::STRING,
                ]
            );

            /** @var DominantPollutantConcentrationRow $row */
            foreach ($result->iterateAssociative() as $row) {
                yield MeasurementRepositoryMapper::mapDailyDominantPollutantConcentrations($row);
            }
        } catch (Exception $exception) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to retrieve daily dominant pollutant concentrations. Measurement repository exception occurred: %s', $exception->getMessage()), $exception);
        }
    }

    /**
     * @param list<Measurement> $measurements
     *
     * @throws DatabaseAccessRepositoryException
     */
    public function save(array $measurements): void
    {
        if ([] === $measurements) {
            return;
        }

        if (\count($measurements) > self::MAX_BATCH_SIZE) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Measurement batch size exceeds the maximum allowed size of %d (received %d).', self::MAX_BATCH_SIZE, \count($measurements)));
        }

        $rows = [];
        $parameters = [];
        $types = [];

        foreach ($measurements as $index => $measurement) {
            $prefix = 'measurement_'.$index.'_';

            $rows[] = \sprintf(
                '(%s)',
                \implode(', ', [
                    ':'.$prefix.'id',
                    ':'.$prefix.'concentration_unit',
                    ':'.$prefix.'concentration_value',
                    ':'.$prefix.'granularity',
                    ':'.$prefix.'status',
                    ':'.$prefix.'source_origin',
                    ':'.$prefix.'source_derivation',
                    ':'.$prefix.'category_name',
                    ':'.$prefix.'category_sub_index',
                    ':'.$prefix.'sampling_point_id',
                    ':'.$prefix.'pollutant_id',
                    ':'.$prefix.'sampling_start',
                    ':'.$prefix.'sampling_end',
                    ':'.$prefix.'created_at',
                ]),
            );

            $parameters[$prefix.'id'] = $measurement->getId();
            $types[$prefix.'id'] = Types::GUID;

            $parameters[$prefix.'concentration_unit'] = $measurement->getConcentration()->getUnit();
            $types[$prefix.'concentration_unit'] = Types::STRING;

            $parameters[$prefix.'concentration_value'] = $measurement->getConcentration()->getValue();
            $types[$prefix.'concentration_value'] = Types::DECIMAL;

            $parameters[$prefix.'granularity'] = $measurement->getGranularity()->value;
            $types[$prefix.'granularity'] = Types::STRING;

            $parameters[$prefix.'status'] = $measurement->getStatus()->value;
            $types[$prefix.'status'] = Types::STRING;

            $parameters[$prefix.'source_origin'] = $measurement->getSource()->getOrigin();
            $types[$prefix.'source_origin'] = Types::STRING;

            $parameters[$prefix.'source_derivation'] = $measurement->getSource()->getDerivation()->value;
            $types[$prefix.'source_derivation'] = Types::STRING;

            $parameters[$prefix.'category_name'] = $measurement->getQualitativeCategory()->getName()->value;
            $types[$prefix.'category_name'] = Types::STRING;

            $parameters[$prefix.'category_sub_index'] = $measurement->getQualitativeCategory()->getSubIndex()->value;
            $types[$prefix.'category_sub_index'] = Types::INTEGER;

            $parameters[$prefix.'sampling_point_id'] = $measurement->getSamplingPoint()->getId();
            $types[$prefix.'sampling_point_id'] = Types::GUID;

            $parameters[$prefix.'pollutant_id'] = $measurement->getPollutant()->getId();
            $types[$prefix.'pollutant_id'] = Types::GUID;

            $parameters[$prefix.'sampling_start'] = $measurement->getSamplingStart();
            $types[$prefix.'sampling_start'] = Types::DATETIMETZ_IMMUTABLE
            ;
            $parameters[$prefix.'sampling_end'] = $measurement->getSamplingEnd();
            $types[$prefix.'sampling_end'] = Types::DATETIMETZ_IMMUTABLE;

            $parameters[$prefix.'created_at'] = $measurement->getCreatedAt();
            $types[$prefix.'created_at'] = Types::DATETIMETZ_IMMUTABLE;
        }

        $sql = \sprintf(
            <<<'SQL'
                INSERT INTO measurements (
                    id,
                    concentration_unit,
                    concentration_value,
                    granularity,
                    status,
                    source_origin,
                    source_derivation,
                    category_name,
                    category_sub_index,
                    sampling_point_id,
                    pollutant_id,
                    sampling_start,
                    sampling_end,
                    created_at
                )
                VALUES %s
                SQL,
            \implode(",\n", $rows),
        );

        try {
            $this->connection->executeStatement($sql, $parameters, $types);
        } catch (Exception $exception) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to insert measurements Measurement repository exception occurred: %s', $exception->getMessage()), $exception);
        }
    }

    /**
     * @throws DatabaseAccessRepositoryException
     */
    public function delete(int $archivedCount, string $cutoff): int
    {
        try {
            $existingRecords = $this->connection->fetchOne(
                <<<'SQL'
                SELECT COUNT(m.id)
                FROM measurements m
                WHERE m.sampling_start < :cutoff::TIMESTAMPTZ
            SQL,
                [
                    'cutoff' => $cutoff,
                ],
                [
                    'cutoff' => Types::STRING,
                ]
            );
        } catch (Exception $exception) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to retrieve measurement count for deletion. Measurement repository exception occurred: %s', $exception->getMessage()), $exception);
        }

        if (!\is_numeric($existingRecords)) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to retrieve measurements for deletion. Expected a numeric result from fetchOne(), got "%s".', \get_debug_type($existingRecords)));
        }

        if ((int) $existingRecords !== $archivedCount) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to delete measurements. Existing records "%s" does not match archived count "%s"', $existingRecords, $archivedCount));
        }

        try {
            /** @var int $deleted */
            $deleted = $this->connection->executeStatement(
                <<<'SQL'
                DELETE FROM measurements
                WHERE sampling_start < :cutoff::TIMESTAMPTZ
            SQL,
                [
                    'cutoff' => $cutoff,
                ],
                [
                    'cutoff' => Types::STRING,
                ]
            );

            return $deleted;
        } catch (Exception $exception) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to delete measurement records. Measurement repository exception occurred: %s', $exception->getMessage()), $exception);
        }
    }

    /**
     * @throws DatabaseAccessRepositoryException
     */
    public function delete(int $archivedCount, \DateTimeImmutable $cutoff): int
    {
        try {
            $existingRecords = $this->connection->fetchOne(
                <<<'SQL'
                SELECT COUNT(m.id)
                FROM measurements m
                WHERE m.sampling_start < :cutoff
            SQL,
                [
                    'cutoff' => $cutoff,
                ],
                [
                    'cutoff' => Types::DATETIME_IMMUTABLE,
                ]
            );
        } catch (Exception $exception) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to retrieve measurement count for deletion. Measurement repository exception occurred: %s', $exception->getMessage()), $exception);
        }

        if (!\is_numeric($existingRecords)) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to retrieve measurements for deletion. Expected a numeric result from fetchOne(), got "%s".', \get_debug_type($existingRecords)));
        }

        //        if ((int) $existingRecords !== $archivedCount) {
        //            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to delete measurements. Existing records "%s" does not match archived count "%s"', $existingRecords, $archivedCount));
        //        }

        try {
            /** @var int $deleted */
            $deleted = $this->connection->executeStatement(
                <<<'SQL'
                DELETE FROM measurements
                WHERE sampling_start < :cutoff
            SQL,
                [
                    'cutoff' => $cutoff,
                ],
                [
                    'cutoff' => Types::DATETIME_IMMUTABLE,
                ]
            );

            return $deleted;
        } catch (Exception $exception) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to delete measurements. Measurement repository exception occurred: %s', $exception->getMessage()), $exception);
        }
    }
}
