<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Service;

use App\AirQualityFinder\Domain\Enum\PollutantAbbreviation;
use App\AirQualityFinder\Domain\Enum\QualitativeName;
use App\AirQualityFinder\Domain\Enum\QualitativeSubIndex;
use App\AirQualityFinder\Domain\Exception\UnclassifiedMeasurementException;
use App\AirQualityFinder\Domain\Exception\UnsupportedMeasurementUnitException;
use App\AirQualityFinder\Domain\ValueObject\Concentration;
use App\AirQualityFinder\Domain\ValueObject\QualitativeCategory;

/**
 * @phpstan-type ConcentrationThresholdBand array{
 *     0: non-negative-int,
 *     1: non-negative-int|null,
 *     2: QualitativeName,
 *     3: QualitativeSubIndex
 * }
 * @phpstan-type ConcentrationThresholdBands array{
 *     0: ConcentrationThresholdBand,
 *     1: ConcentrationThresholdBand,
 *     2: ConcentrationThresholdBand,
 *     3: ConcentrationThresholdBand,
 *     4: ConcentrationThresholdBand,
 *     5: ConcentrationThresholdBand
 * }
 * @phpstan-type ConcentrationThresholdBandingData array{
 *     "PM2.5": ConcentrationThresholdBands,
 *     "PM10": ConcentrationThresholdBands,
 *     "O3": ConcentrationThresholdBands,
 *     "NO2": ConcentrationThresholdBands,
 *     "SO2": ConcentrationThresholdBands
 * }
 */
final readonly class QualitativeCategoryClassifier
{
    /** @var non-empty-string */
    private const string RECOGNIZED_UNIT = 'µg/m³';

    /** @var ConcentrationThresholdBandingData */
    private const array THRESHOLDS = [
        'PM2.5' => [
            [0, 6, QualitativeName::GOOD, QualitativeSubIndex::ONE],
            [6, 16, QualitativeName::FAIR, QualitativeSubIndex::TWO],
            [16, 51, QualitativeName::MODERATE, QualitativeSubIndex::THREE],
            [51, 91, QualitativeName::POOR, QualitativeSubIndex::FOUR],
            [91, 140, QualitativeName::VERY_POOR, QualitativeSubIndex::FIVE],
            [140, null, QualitativeName::EXTREMELY_POOR, QualitativeSubIndex::SIX],
        ],
        'PM10' => [
            [0, 16, QualitativeName::GOOD, QualitativeSubIndex::ONE],
            [16, 46, QualitativeName::FAIR, QualitativeSubIndex::TWO],
            [46, 121, QualitativeName::MODERATE, QualitativeSubIndex::THREE],
            [121, 196, QualitativeName::POOR, QualitativeSubIndex::FOUR],
            [196, 270, QualitativeName::VERY_POOR, QualitativeSubIndex::FIVE],
            [270, null, QualitativeName::EXTREMELY_POOR, QualitativeSubIndex::SIX],
        ],
        'O3' => [
            [0, 61, QualitativeName::GOOD, QualitativeSubIndex::ONE],
            [61, 101, QualitativeName::FAIR, QualitativeSubIndex::TWO],
            [101, 121, QualitativeName::MODERATE, QualitativeSubIndex::THREE],
            [121, 161, QualitativeName::POOR, QualitativeSubIndex::FOUR],
            [161, 180, QualitativeName::VERY_POOR, QualitativeSubIndex::FIVE],
            [180, null, QualitativeName::EXTREMELY_POOR, QualitativeSubIndex::SIX],
        ],
        'NO2' => [
            [0, 11, QualitativeName::GOOD, QualitativeSubIndex::ONE],
            [11, 26, QualitativeName::FAIR, QualitativeSubIndex::TWO],
            [26, 61, QualitativeName::MODERATE, QualitativeSubIndex::THREE],
            [61, 101, QualitativeName::POOR, QualitativeSubIndex::FOUR],
            [101, 150, QualitativeName::VERY_POOR, QualitativeSubIndex::FIVE],
            [150, null, QualitativeName::EXTREMELY_POOR, QualitativeSubIndex::SIX],
        ],
        'SO2' => [
            [0, 21, QualitativeName::GOOD, QualitativeSubIndex::ONE],
            [21, 41, QualitativeName::FAIR, QualitativeSubIndex::TWO],
            [41, 126, QualitativeName::MODERATE, QualitativeSubIndex::THREE],
            [126, 191, QualitativeName::POOR, QualitativeSubIndex::FOUR],
            [191, 275, QualitativeName::VERY_POOR, QualitativeSubIndex::FIVE],
            [275, null, QualitativeName::EXTREMELY_POOR, QualitativeSubIndex::SIX],
        ],
    ];

    /**
     * @throws UnsupportedMeasurementUnitException
     * @throws UnclassifiedMeasurementException
     */
    public static function classify(
        PollutantAbbreviation $abbreviation,
        Concentration $concentration,
    ): QualitativeCategory {
        $value = (float) $concentration->getValue();
        $unit = $concentration->getUnit();

        if (self::RECOGNIZED_UNIT !== $unit) {
            throw new UnsupportedMeasurementUnitException(\sprintf('Expected "%s", received "%s".', self::RECOGNIZED_UNIT, $unit));
        }

        foreach (self::THRESHOLDS[$abbreviation->value] as [$minimum, $maximum, $name, $subIndex]) {
            if (
                $value >= $minimum
                && (null === $maximum || $value < $maximum)
            ) {
                return QualitativeCategory::create(
                    name: $name,
                    subIndex: $subIndex,
                );
            }
        }

        throw new UnclassifiedMeasurementException(\sprintf('Unable to classify concentration "%s" for pollutant "%s".', $value, $abbreviation->value));
    }
}
