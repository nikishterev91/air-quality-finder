<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Repository;

use App\AirQualityFinder\Application\Contract\Adapter\AverageCityAirQualityRepositoryInterface;
use App\AirQualityFinder\Application\DTO\Payload\AirQualityPeriod;
use App\AirQualityFinder\Application\DTO\Result\CleanestCity;
use App\AirQualityFinder\Application\Exception\DatabaseAccessRepositoryException;
use App\AirQualityFinder\Domain\Entity\AverageCityAirQuality;
use App\AirQualityFinder\Domain\Enum\PollutantAbbreviation;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Mapper\AirQualityRepositoryMapper;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Types\Types;

/**
 * @phpstan-type CleanestCityData array{
 *      city_name: non-empty-string,
 *      qualitative_category: non-empty-string,
 *      average_sub_index: numeric-string,
 *      dominant_pollutant_abbreviation: value-of<PollutantAbbreviation>,
 *      average_concentration: numeric-string,
 *      concentration_unit: non-empty-string
 *  }
 */
final readonly class AverageCityAirQualityRepository implements AverageCityAirQualityRepositoryInterface
{
    private const int MAX_BATCH_SIZE = 4_000;

    public function __construct(
        private Connection $connection,
    ) {
    }

    /**
     * @throws DatabaseAccessRepositoryException
     */
    public function findLatestAggregationDate(): ?string
    {
        try {
            $result = $this->connection->fetchOne(
                <<<'SQL'
                    SELECT caqa.measured_at
                    FROM city_air_quality_averages caqa
                    ORDER BY caqa.measured_at DESC
                    LIMIT 1
                SQL
            );
        } catch (Exception $exception) {
            throw DatabaseAccessRepositoryException::create('Unable to extract latest aggregation date.', $exception);
        }

        if (false === $result) {
            return null;
        }

        if (!\is_string($result)) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Unexpected result type "%s" when extracting latest aggregation date.', \get_debug_type($result)));
        }

        return $result;
    }

    /**
     * @throws DatabaseAccessRepositoryException
     */
    public function findCleanestCity(AirQualityPeriod $period): CleanestCity
    {
        try {
            /** @var CleanestCityData|false $result */
            $result = $this->connection->fetchAssociative(
                <<<'SQL'
                WITH city_pollutant_period AS (
                    SELECT
                        c.id AS city_id,
                        c.name AS city_name,
                        p.abbreviation AS dominant_pollutant_abbreviation,
                        AVG(caqa.category_sub_index) AS average_sub_index,
                        AVG(caqa.average_concentration_value) AS average_concentration,
                        MAX(caqa.category_name) AS qualitative_category,
                        MAX(caqa.average_concentration_unit) AS concentration_unit
                    FROM city_air_quality_averages caqa
                    INNER JOIN cities c
                        ON caqa.city_id = c.id
                    INNER JOIN pollutants p
                        ON caqa.dominant_pollutant_id = p.id
                    WHERE caqa.measured_at >= :from
                        AND caqa.measured_at <= :to
                    GROUP BY
                        c.id,
                        c.name,
                        p.id,
                        p.abbreviation
                ),
                ranked AS (
                    SELECT
                        *,
                        ROW_NUMBER() OVER (
                            ORDER BY
                                average_sub_index ASC,
                                CASE dominant_pollutant_abbreviation
                                    WHEN :pm25 THEN 1
                                    WHEN :no2 THEN 2
                                    WHEN :o3 THEN 3
                                    ELSE 4
                                END ASC,
                                city_name ASC
                    ) AS ranking
                    FROM city_pollutant_period
                )
                SELECT
                    city_name,
                    qualitative_category,
                    dominant_pollutant_abbreviation,
                    average_sub_index,
                    average_concentration,
                    concentration_unit
            FROM ranked
            WHERE ranking = 1;
            SQL,
                [
                    'pm25' => PollutantAbbreviation::PM25->value,
                    'no2' => PollutantAbbreviation::NO2->value,
                    'o3' => PollutantAbbreviation::O3->value,
                    'from' => $period->startDate,
                    'to' => $period->endDate,
                ],
                [
                    'pm25' => Types::STRING,
                    'no2' => Types::STRING,
                    'o3' => Types::STRING,
                    'from' => Types::DATETIME_IMMUTABLE,
                    'to' => Types::DATETIME_IMMUTABLE,
                ]
            );

            if (false === $result) {
                throw DatabaseAccessRepositoryException::create('Unable to extract the cleanest city data. AverageAirQualityRepository exception occurred: No results have been found.');
            }

            return AirQualityRepositoryMapper::mapCleanestCity($result);
        } catch (Exception $exception) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to extract the cleanest city data. AverageAirQualityRepository exception occurred: %s', $exception->getMessage()), $exception);
        }
    }

    /**
     * @param list<AverageCityAirQuality> $aggregativeData
     *
     * @throws DatabaseAccessRepositoryException
     */
    public function save(array $aggregativeData): void
    {
        if ([] === $aggregativeData) {
            return;
        }

        if (\count($aggregativeData) > self::MAX_BATCH_SIZE) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Dominant concentration batch size exceeds the maximum allowed size of %d (received %d).', self::MAX_BATCH_SIZE, \count($aggregativeData)));
        }

        $rows = [];
        $parameters = [];
        $types = [];

        foreach ($aggregativeData as $index => $averageCityAirQuality) {
            $prefix = 'city_air_quality_'.$index.'_';

            $rows[] = \sprintf(
                '(%s)',
                \implode(', ', [
                    ':'.$prefix.'id',
                    ':'.$prefix.'city_id',
                    ':'.$prefix.'dominant_pollutant_id',
                    ':'.$prefix.'source_origin',
                    ':'.$prefix.'source_derivation',
                    ':'.$prefix.'category_name',
                    ':'.$prefix.'category_sub_index',
                    ':'.$prefix.'average_concentration_unit',
                    ':'.$prefix.'average_concentration_value',
                    ':'.$prefix.'granularity',
                    ':'.$prefix.'measured_at',
                    ':'.$prefix.'created_at',
                ]),
            );

            $parameters[$prefix.'id'] = $averageCityAirQuality->getId();
            $types[$prefix.'id'] = Types::GUID;

            $parameters[$prefix.'city_id'] = $averageCityAirQuality->getCity()->getId();
            $types[$prefix.'city_id'] = Types::GUID;

            $parameters[$prefix.'dominant_pollutant_id'] = $averageCityAirQuality->getDominantPollutant()->getId();
            $types[$prefix.'dominant_pollutant_id'] = Types::GUID;

            $parameters[$prefix.'source_origin'] = $averageCityAirQuality->getSource()->getOrigin();
            $types[$prefix.'source_origin'] = Types::STRING;

            $parameters[$prefix.'source_derivation'] = $averageCityAirQuality->getSource()->getDerivation()->value;
            $types[$prefix.'source_derivation'] = Types::STRING;

            $parameters[$prefix.'category_name'] = $averageCityAirQuality->getQualitativeCategory()->getName()->value;
            $types[$prefix.'category_name'] = Types::STRING;

            $parameters[$prefix.'category_sub_index'] = $averageCityAirQuality->getQualitativeCategory()->getSubIndex()->value;
            $types[$prefix.'category_sub_index'] = Types::INTEGER;

            $parameters[$prefix.'average_concentration_unit'] = $averageCityAirQuality->getAverageConcentration()->getUnit();
            $types[$prefix.'average_concentration_unit'] = Types::STRING;

            $parameters[$prefix.'average_concentration_value'] = $averageCityAirQuality->getAverageConcentration()->getValue();
            $types[$prefix.'average_concentration_value'] = Types::DECIMAL;

            $parameters[$prefix.'granularity'] = $averageCityAirQuality->getGranularity()->value;
            $types[$prefix.'granularity'] = Types::STRING;

            $parameters[$prefix.'measured_at'] = $averageCityAirQuality->getMeasuredAt();
            $types[$prefix.'sampling_start'] = Types::DATETIMETZ_IMMUTABLE;

            $parameters[$prefix.'created_at'] = $averageCityAirQuality->getCreatedAt();
            $types[$prefix.'created_at'] = Types::DATETIMETZ_IMMUTABLE;
        }

        $sql = \sprintf(
            <<<'SQL'
                INSERT INTO city_air_quality_averages (
                    id,
                    city_id,
                    dominant_pollutant_id,
                    source_origin,
                    source_derivation,
                    category_name,
                    category_sub_index,
                    average_concentration_unit,
                    average_concentration_value,
                    granularity,
                    measured_at,
                    created_at
                )
                VALUES %s
                SQL,
            \implode(",\n", $rows),
        );

        try {
            $this->connection->executeStatement($sql, $parameters, $types);
        } catch (Exception $exception) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to insert daily maximum concentrations. AverageAirQualityRepository exception occurred: %s', $exception->getMessage()), $exception);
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
                SELECT COUNT(caqa.id)
                FROM city_air_quality_averages caqa
                WHERE caqa.measured_at < :cutoff::TIMESTAMPTZ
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
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to retrieve city air quality averages for deletion. Expected a numeric result from fetchOne(), got "%s".', \get_debug_type($existingRecords)));
        }

        if ((int) $existingRecords !== $archivedCount) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to delete averages. Existing records "%s" does not match archived count "%s"', $existingRecords, $archivedCount));
        }

        try {
            /** @var int $deleted */
            $deleted = $this->connection->executeStatement(
                <<<'SQL'
                DELETE FROM city_air_quality_averages caqa
                WHERE caqa.measured_at < :cutoff::TIMESTAMPTZ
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
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to delete measurements. Measurement repository exception occurred: %s', $exception->getMessage()), $exception);
        }
    }
}
