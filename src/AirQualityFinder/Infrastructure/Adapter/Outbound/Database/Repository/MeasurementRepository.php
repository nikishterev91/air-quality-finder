<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Repository;

use App\AirQualityFinder\Application\Contract\Adapter\MeasurementRepositoryInterface;
use App\AirQualityFinder\Application\Exception\DatabaseAccessRepositoryException;
use App\AirQualityFinder\Domain\Entity\Measurement;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Types\Types;

final readonly class MeasurementRepository implements MeasurementRepositoryInterface
{
    private const int MAX_BATCH_SIZE = 4000;

    public function __construct(
        private Connection $connection,
    ) {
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

            unset($measurements);

            \gc_collect_cycles();
        } catch (Exception $exception) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to insert measurements Measurement repository exception occurred: %s', $exception->getMessage()), $exception);
        }
    }
}
