<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea\Reader;

use App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea\EeaDataSource;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea\Exception\InvalidObservationReaderInputException;
use Symfony\Component\Process\Process;

/**
 * @phpstan-import-type ValidityData from EeaDataSource
 */
final readonly class EeaObservationReader
{
    /**
     * @param list<non-empty-string> $targetPaths
     * @param list<int>              $pollutants
     * @param list<non-empty-string> $samplingPoints
     * @param ValidityData           $validity
     *
     * @throws InvalidObservationReaderInputException
     */
    public function read(
        array $targetPaths,
        array $pollutants,
        array $samplingPoints,
        array $validity,
        int $verification,
    ): Process {
        $this->validateFilterData($targetPaths, $pollutants, $samplingPoints);

        $sql = $this->buildQuery($targetPaths, $pollutants, $samplingPoints, $validity, $verification);

        return new Process([
            'duckdb',
            '-jsonlines',
            ':memory:',
            '-c',
            $sql,
        ]);
    }

    /**
     * @param list<non-empty-string> $targetPaths
     * @param list<int>              $pollutants
     * @param list<non-empty-string> $samplingPoints
     *
     * @phpstan-assert non-empty-list<non-empty-string> $targetPaths
     * @phpstan-assert non-empty-list<integer>          $pollutants
     * @phpstan-assert non-empty-list<non-empty-string> $samplingPoints
     *
     * @throws InvalidObservationReaderInputException
     */
    private function validateFilterData(
        array $targetPaths,
        array $pollutants,
        array $samplingPoints,
    ): void {
        if ([] === $targetPaths) {
            throw InvalidObservationReaderInputException::create('At least one Parquet file path must be provided.');
        }

        if ([] === $pollutants) {
            throw InvalidObservationReaderInputException::create('At least one pollutant identifier must be provided.');
        }

        if ([] === $samplingPoints) {
            throw InvalidObservationReaderInputException::create('At least one sampling point identifier must be provided.');
        }
    }

    /**
     * @param non-empty-list<non-empty-string> $targetPaths
     * @param non-empty-list<int>              $pollutantIdentifiers
     * @param non-empty-list<non-empty-string> $samplingPointIdentifiers
     * @param ValidityData                     $validity
     */
    private function buildQuery(
        array $targetPaths,
        array $pollutantIdentifiers,
        array $samplingPointIdentifiers,
        array $validity,
        int $verification,
    ): string {
        $paths = $this->buildStringList($targetPaths);

        $conditions = [
            \sprintf('Pollutant IN (%s)', $this->buildIntegerList($pollutantIdentifiers)),
            \sprintf('SamplingPoint IN (%s)', $this->buildStringList($samplingPointIdentifiers)),
            \sprintf('Validity IN (%s)', $this->buildIntegerList($validity)),
            \sprintf('Verification = %d', $verification),
            // Filter Noise metrics
            $conditions[] = '"Value" >= 0',
        ];

        return \sprintf(
            <<<'SQL'
        SELECT "Samplingpoint" as sampling_point_external_id,
               "Pollutant"     as pollutant_code,
               "Start"         as measurement_start_date,
               "End"           as measurement_end_date,
               "Value"         as concentration_value,
               "Unit"          as unit,
               "AggType"       as aggregation_type,
               "Validity"      as validity,
               "Verification"  as verification
        FROM read_parquet([%s])
        WHERE %s;
        SQL,
            $paths,
            \implode("\nAND ", $conditions)
        );
    }

    /**
     * @param list<non-empty-string> $values
     */
    private function buildStringList(array $values): string
    {
        return \implode(', ', \array_map(
            static fn (string $value): string => "'".\str_replace("'", "''", $value)."'",
            $values
        ));
    }

    /**
     * @param list<int> $values
     */
    private function buildIntegerList(array $values): string
    {
        return \implode(', ', $values);
    }
}
