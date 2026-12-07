<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * @phpstan-type DataSourceData array{
 *     sampling_point_external_id: non-empty-string,
 *     pollutant_code: int,
 *     measurement_start_date: non-empty-string,
 *     measurement_end_date: non-empty-string,
 *     concentration_value: numeric-string,
 *     unit: 'ug.m-3',
 *     aggregation_type: 'day'|'hour',
 *     validity: 1|4,
 *     verification: 1,
 * }
 */
final class EeaDataSourceValidator
{
    private const string REGEX_FLOATING_POINT_PATTERN = '/^-?\d+(?:\.\d+)?$/';

    private ?Constraint $constraints = null;

    public function __construct(
        private readonly ValidatorInterface $validator,
    ) {
    }

    /**
     * @param array<array-key, mixed> $payload
     * @param list<int>               $pollutantIdentifiers
     * @param list<non-empty-string>  $samplingPointIdentifiers
     *
     * @phpstan-assert DataSourceData $payload
     *
     * @throws ValidationFailedException
     */
    public function validate(
        array $payload,
        array $pollutantIdentifiers,
        array $samplingPointIdentifiers,
    ): void {
        if (null === $this->constraints) {
            $this->constraints = $this->getConstraints($pollutantIdentifiers, $samplingPointIdentifiers);
        }

        $this->validatePayload($payload, $this->constraints);
    }

    /**
     * @param list<int>              $pollutantIdentifiers
     * @param list<non-empty-string> $samplingPointIdentifiers
     */
    private function getConstraints(
        array $pollutantIdentifiers,
        array $samplingPointIdentifiers,
    ): Constraint {
        return new Collection(
            fields: [
                'sampling_point_external_id' => new Assert\Sequentially([
                    new Assert\NotBlank(
                        message: 'The "sampling_point_external_id" field is missing or blank in the EEA observation data.',
                    ),
                    new Assert\Type(
                        type: 'string',
                        message: 'The "sampling_point_external_id" field in the EEA observation data must be a string.',
                    ),
                    new Assert\Choice(
                        choices: $samplingPointIdentifiers,
                        message: 'The "sampling_point_external_id" field in the EEA observation data contains an unknown sampling point identifier.',
                    ),
                ]),
                'pollutant_code' => new Assert\Sequentially([
                    new Assert\NotNull(
                        message: 'The "pollutant_code" field is missing in the EEA observation data.',
                    ),
                    new Assert\Type(
                        type: 'integer',
                        message: 'The "pollutant_code" field in the EEA observation data must be an integer.',
                    ),
                    new Assert\Choice(
                        choices: $pollutantIdentifiers,
                        message: 'The "pollutant_code" field in the EEA observation data contains an unsupported pollutant identifier.',
                    ),
                ]),
                'measurement_start_date' => new Assert\Sequentially([
                    new Assert\NotBlank(
                        message: 'The "Start" field is missing or blank in the EEA observation data.',
                    ),
                    new Assert\Type(
                        type: 'string',
                        message: 'The "measurement_start_date" field in the EEA observation data must be a string.',
                    ),
                    new Assert\DateTime(
                        message: 'The "measurement_start_date" field in the EEA observation data must contain a valid date and time.',
                    ),
                ]),
                'measurement_end_date' => new Assert\Sequentially([
                    new Assert\NotBlank(
                        message: 'The "measurement_end_date" field is missing or blank in the EEA observation data.',
                    ),
                    new Assert\Type(
                        type: 'string',
                        message: 'The "measurement_end_date" field in the EEA observation data must be a string.',
                    ),
                    new Assert\DateTime(
                        message: 'The "End" field in the EEA observation data must contain a valid date and time.',
                    ),
                ]),
                'concentration_value' => new Assert\Sequentially([
                    new Assert\NotNull(
                        message: 'The "concentration_value" field is missing in the EEA observation data.',
                    ),
                    new Assert\Type(
                        type: ['integer', 'float', 'string'],
                        message: 'The "concentration_value" field in the EEA observation data must be numeric.',
                    ),
                    new Assert\Regex(
                        pattern: self::REGEX_FLOATING_POINT_PATTERN,
                        message: 'The "concentration_value" field in the EEA observation data must contain a valid numeric value.',
                    ),
                ]),
                'unit' => new Assert\Sequentially([
                    new Assert\NotBlank(
                        message: 'The "unit" field is missing or blank in the EEA observation data.',
                    ),
                    new Assert\Type(
                        type: 'string',
                        message: 'The "unit" field in the EEA observation data must be a string.',
                    ),
                    new Assert\Choice(
                        choices: ['ug.m-3'],
                        message: 'The "unit" field in the EEA observation data must be "ug.m-3".',
                    ),
                ]),
                'aggregation_type' => new Assert\Sequentially([
                    new Assert\NotBlank(
                        message: 'The "aggregation_type" field is missing or blank in the EEA observation data.',
                    ),
                    new Assert\Type(
                        type: 'string',
                        message: 'The "aggregation_type" field in the EEA observation data must be a string.',
                    ),
                    new Assert\Choice(
                        choices: ['day', 'hour'],
                        message: 'The "aggregation_type" field in the EEA observation data must be either "day" or "hour".',
                    ),
                ]),
                'validity' => new Assert\Sequentially([
                    new Assert\NotNull(
                        message: 'The "validity" field is missing in the EEA observation data.',
                    ),
                    new Assert\Type(
                        type: 'integer',
                        message: 'The "validity" field in the EEA observation data must be an integer.',
                    ),
                    new Assert\Choice(
                        choices: [1, 4],
                        message: 'The "validity" field in the EEA observation data must be either 1 or 4.',
                    ),
                ]),
                'verification' => new Assert\Sequentially([
                    new Assert\NotNull(
                        message: 'The "verification" field is missing in the EEA observation data.',
                    ),
                    new Assert\Type(
                        type: 'integer',
                        message: 'The "verification" field in the EEA observation data must be an integer.',
                    ),
                    new Assert\Choice(
                        choices: [1],
                        message: 'The "verification" field in the EEA observation data must be 1.',
                    ),
                ]),
            ],
            allowExtraFields: false,
            allowMissingFields: false,
            extraFieldsMessage: 'The "{{ field }}" field is not supported in the EEA observation data.',
            missingFieldsMessage: 'The "{{ field }}" field is missing from the EEA observation data.',
        );
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @throws ValidationFailedException
     */
    private function validatePayload(array $payload, Constraint $constraints): void
    {
        $violations = $this->validator->validate($payload, $constraints);

        if (0 === $violations->count()) {
            return;
        }

        throw new ValidationFailedException(null, $violations);
    }
}
