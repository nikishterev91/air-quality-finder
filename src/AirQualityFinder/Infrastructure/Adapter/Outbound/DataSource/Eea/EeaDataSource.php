<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea;

use App\AirQualityFinder\Application\Contract\Service\DataSourceInterface;
use App\AirQualityFinder\Application\DTO\Input\ObservationRetrievalCriteria;
use App\AirQualityFinder\Application\DTO\Payload\Observation;
use App\AirQualityFinder\Application\Exception\DataSourceException;
use App\AirQualityFinder\Domain\Enum\PollutantAbbreviation;
use App\AirQualityFinder\Domain\Enum\TemporalGranularity;
use App\AirQualityFinder\Domain\Enum\ValidityStatus;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea\Downloader\EeaFileDownloader;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea\Exception\InvalidPollutantExternalIdException;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea\Extractor\EeaArchiveExtractor;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea\Reader\EeaObservationReader;
use App\AirQualityFinder\Infrastructure\Utilities\DateConverter;
use App\AirQualityFinder\Infrastructure\Utilities\ViolationListFormatter;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * @phpstan-type OptionsPayload array{
 *     json: array{
 *        countries: non-empty-list<'BG'>,
 *        cities: list<non-empty-string>,
 *        pollutants: non-empty-list<value-of<PollutantAbbreviation>>,
 *        dataset: 1|2,
 *        dateTimeStart: string,
 *        dateTimeEnd: string,
 *        aggregationType: 'hour'|'day',
 *        compress: true
 *     }
 * }
 * @phpstan-type ValidityData array{
 *     0: 1,
 *     1: 4,
 * }
 *
 * @phpstan-import-type DataSourceData from EeaDataSourceValidator
 */
final class EeaDataSource implements DataSourceInterface
{
    private const int VERIFICATION = 1;

    private const string COUNTRY_CODE = 'BG';

    /** @var ValidityData */
    private const array VALIDITY_VALUES = [1, 4];

    /** @var array<value-of<TemporalGranularity>, 'day'|'hour'> */
    private const array AGGREGATION_TYPE_LOOK_UP = [
        TemporalGranularity::DAILY->value => 'day',
        TemporalGranularity::HOURLY->value => 'hour',
    ];

    /** @var array<value-of<ValidityStatus>, 1|2> */
    private const array DATA_SET_LOOK_UP = [
        ValidityStatus::VALIDATED->value => 2,
        ValidityStatus::PRELIMINARY_UP_TO_DATE->value => 1,
    ];

    private ?string $targetPath = null;

    /** @var non-empty-list<non-empty-string>|array{} */
    private array $extractionPaths = [];

    private ?Process $process = null;

    /** @var non-empty-list<int>|array{} */
    private array $pollutantCodes = [];

    /** @var non-empty-list<non-empty-string>|array{} */
    private array $samplingPointIdentifiers = [];

    public function __construct(
        private readonly EeaFileDownloader $fileDownLoader,
        private readonly EeaArchiveExtractor $archiveExtractor,
        private readonly EeaObservationReader $reader,
        private readonly EeaDataSourceValidator $validator,
        private readonly Filesystem $fileSystem,
    ) {
    }

    /**
     * @throws DataSourceException
     */
    public function prepare(ObservationRetrievalCriteria $criteria): void
    {
        $this->pollutantCodes = $this->mapPollutantExternalIds($criteria->pollutantIdentifiers);
        $this->samplingPointIdentifiers = $criteria->samplingPointIdentifiers;

        $options = $this->translateCriteriaToOptions($criteria);

        $this->targetPath = $this->fileDownLoader->download($options);

        $this->extractionPaths = $this->archiveExtractor->extract($this->targetPath);

        $this->process = $this->reader->read(
            targetPaths: $this->extractionPaths,
            pollutants: $this->pollutantCodes,
            samplingPoints: $this->samplingPointIdentifiers,
            validity: self::VALIDITY_VALUES,
            verification: self::VERIFICATION
        );
    }

    /**
     * @return \Generator<int, Observation>
     *
     * @throws DataSourceException
     */
    public function provide(): \Generator
    {
        if (null === $this->process || [] === $this->pollutantCodes || [] === $this->samplingPointIdentifiers) {
            throw DataSourceException::create('EEA observation retrieval has not been prepared. Call prepare() before provide().');
        }

        $process = $this->process;
        $process->setTimeout(3600);
        $process->start();

        $buffer = '';
        $lineNumber = 0;

        foreach ($process as $type => $output) {
            if (Process::OUT !== $type) {
                continue;
            }

            $buffer .= $output;

            $process->clearOutput();

            while (false !== ($position = \strpos($buffer, "\n"))) {
                $line = \trim(\substr($buffer, 0, $position));
                $buffer = \substr($buffer, $position + 1);

                if ('' === $line) {
                    continue;
                }

                ++$lineNumber;

                $data = $this->decodeObservation($line, $lineNumber);
                $this->validate($data);

                yield EeaDataSourceMapper::map($data);
            }
        }

        if ('' !== \trim($buffer)) {
            ++$lineNumber;

            $data = $this->decodeObservation(\trim($buffer), $lineNumber);
            $this->validate($data);

            yield EeaDataSourceMapper::map($data);
        }

        if (!$process->isSuccessful()) {
            throw DataSourceException::create(\sprintf('DuckDB observation retrieval failed with exit code %d: %s', $process->getExitCode() ?? -1, \trim($process->getErrorOutput())));
        }
    }

    public function cleanup(): void
    {
        if (null !== $this->process && $this->process->isRunning()) {
            $this->process->stop();
        }

        $this->process = null;

        $this->fileSystem->remove([
            ...$this->extractionPaths,
            ...\array_filter([$this->targetPath]),
        ]);

        $this->targetPath = null;
        $this->extractionPaths = [];
        $this->pollutantCodes = [];
        $this->samplingPointIdentifiers = [];
    }

    /**
     * @return OptionsPayload
     */
    private function translateCriteriaToOptions(ObservationRetrievalCriteria $criteria): array
    {
        /** @var OptionsPayload $options */
        $options = [
            'json' => [
                'countries' => [self::COUNTRY_CODE],
                'cities' => $criteria->cityNames,
                'pollutants' => \array_column(PollutantAbbreviation::cases(), 'value'),
                'dataset' => self::DATA_SET_LOOK_UP[$criteria->status->value],
                'dateTimeStart' => DateConverter::formatDateTime(
                    dateTime: $criteria->requestedFrom,
                    timezone: 'UTC',
                    format: \DateTimeInterface::RFC3339_EXTENDED
                ),
                'dateTimeEnd' => DateConverter::formatDateTime(
                    dateTime: $criteria->requestedTo,
                    timezone: 'UTC',
                    format: \DateTimeInterface::RFC3339_EXTENDED
                ),
                'aggregationType' => self::AGGREGATION_TYPE_LOOK_UP[$criteria->granularity->value],
                'compress' => true,
            ],
        ];

        return $options;
    }

    /**
     * @param list<non-empty-string> $externalIds
     *
     * @return list<int>
     */
    private function mapPollutantExternalIds(array $externalIds): array
    {
        return \array_map(
            static function (string $externalId): int {
                $id = \filter_var($externalId, FILTER_VALIDATE_INT);

                if (false === $id) {
                    throw InvalidPollutantExternalIdException::create(\sprintf('Invalid pollutant external ID "%s". Expected an integer.', $externalId));
                }

                return $id;
            },
            $externalIds
        );
    }

    /**
     * @return array<array-key, mixed>
     */
    private function decodeObservation(
        string $line,
        int $lineNumber,
    ): array {
        try {
            $data = \json_decode($line, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw DataSourceException::create(\sprintf('Unable to decode DuckDB JSON output at line %d: %s', $lineNumber, $exception->getMessage()));
        }

        if (!\is_array($data)) {
            throw DataSourceException::create(\sprintf('Unexpected DuckDB JSON output at line %d.', $lineNumber));
        }

        return $data;
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @phpstan-assert DataSourceData $data
     */
    private function validate(array $data): void
    {
        try {
            $this->validator->validate($data, $this->pollutantCodes, $this->samplingPointIdentifiers);
        } catch (ValidationFailedException $exception) {
            try {
                $errorMessage = \json_encode(
                    ViolationListFormatter::format($exception->getViolations()),
                    JSON_THROW_ON_ERROR
                );
            } catch (\JsonException $exception) {
                $errorMessage = 'Unable to parse JSON Violation messages: '.$exception->getMessage();
            }

            throw DataSourceException::create(\sprintf('DuckDb return invalid dataset result from the Eea download API service. Validation failed: %s', $errorMessage), $exception);
        }
    }
}
