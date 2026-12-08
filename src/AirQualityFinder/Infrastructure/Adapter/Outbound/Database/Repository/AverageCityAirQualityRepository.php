<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Repository;

use App\AirQualityFinder\Application\Contract\Adapter\AverageCityAirQualityRepositoryInterface;
use App\AirQualityFinder\Application\Exception\DatabaseAccessRepositoryException;
use App\AirQualityFinder\Domain\Entity\AverageCityAirQuality;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Types\Types;

final readonly class AverageCityAirQualityRepository implements AverageCityAirQualityRepositoryInterface
{
    private const int MAX_BATCH_SIZE = 4_000;

    public function __construct(
        private Connection $connection,
    ) {
    }

    /**
     * @param list<AverageCityAirQuality> $averageAirQualityData
     *
     * @throws DatabaseAccessRepositoryException
     */
    public function save(array $averageAirQualityData): void
    {
        if ([] === $averageAirQualityData) {
            return;
        }

        if (\count($averageAirQualityData) > self::MAX_BATCH_SIZE) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Dominant concentration batch size exceeds the maximum allowed size of %d (received %d).', self::MAX_BATCH_SIZE, \count($averageAirQualityData)));
        }

        $rows = [];
        $parameters = [];
        $types = [];

        foreach ($averageAirQualityData as $index => $averageCityAirQuality) {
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
}
