<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea;

use App\AirQualityFinder\Application\Contract\Service\DataSourceInterface;
use App\AirQualityFinder\Application\DTO\Input\ObservationRetrievalCriteria;
use App\AirQualityFinder\Domain\Enum\PollutantAbbreviation;
use App\AirQualityFinder\Domain\Enum\TemporalGranularity;
use App\AirQualityFinder\Domain\Enum\ValidityStatus;
use App\AirQualityFinder\Infrastructure\Utilities\DateConverter;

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
 */
final readonly class EeaDataSource implements DataSourceInterface
{
    private const string COUNTRY_CODE = 'BG';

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

    public function __construct(
        private EeaFileDownloader $fileDownLoader,
        private EeaArchiveExtractor $archiveExtractor,
    ) {
    }

    //    /**
    //     * @return \Generator<int, ObservationData>
    //     */
    public function provide(ObservationRetrievalCriteria $criteria): void
    {
        $options = $this->translateCriteriaToOptions($criteria);

        $targetPath = $this->fileDownLoader->download($options);
        $this->archiveExtractor->extract($targetPath);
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
}
