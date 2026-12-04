<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * @phpstan-type CityResponsePayload array{
 *     countryCode: 'BG',
 *     cityName: non-empty-string
 * }
 * @phpstan-type SamplingPointResponsePayload array{
 *     localid: non-empty-string
 * }
 * @phpstan-type PollutantResponsePayload array{
 *     notation: non-empty-string,
 *     code: int
 * }
 */
final readonly class EeaResponseValidator
{
    public function __construct(
        private ValidatorInterface $validator,
    ) {
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @phpstan-assert list<CityResponsePayload> $payload
     *
     * @throws ValidationFailedException
     */
    public function validateCities(array $payload): void
    {
        $constraints = new Assert\All(
            constraints: new Collection(
                fields: [
                    'countryCode' => new Assert\Sequentially([
                        new Assert\NotBlank(
                            message: 'The "countryCode" field is missing or blank in the EEA city response.',
                        ),
                        new Assert\Type(
                            type: 'string',
                            message: 'The "countryCode" field in the EEA city response must be a string.',
                        ),
                        new Assert\Choice(
                            choices: ['BG'],
                            message: 'The "countryCode" field in the EEA city response must have the value "BG".',
                        ),
                    ]),
                    'cityName' => new Assert\Sequentially([
                        new Assert\NotBlank(
                            message: 'The "countryName" field is missing or blank in the EEA city response.',
                        ),
                        new Assert\Type(
                            type: 'string',
                            message: 'The "countryName" field in the EEA city response must be a string.',
                        ),
                    ]),
                ],
                allowExtraFields: true,
            ),
        );

        $this->validate($payload, $constraints);
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @phpstan-assert list<SamplingPointResponsePayload> $payload
     *
     * @throws ValidationFailedException
     */
    public function validateSamplingPointsForCity(array $payload): void
    {
        $constraint = new Assert\All(
            constraints: new Collection(
                fields: [
                    'localid' => new Assert\Sequentially([
                        new Assert\NotBlank(
                            message: 'The "localid" field is missing or blank in the EEA sampling point response.',
                        ),
                        new Assert\Type(
                            type: 'string',
                            message: 'The "localid" field in the EEA sampling point response must be a string.',
                        ),
                        new Assert\Length(
                            min: 1,
                            max: 50,
                            minMessage: 'The "localid" field in the EEA sampling point response field must not be empty.',
                            maxMessage: 'The "localid" field in the EEA sampling point response field must not exceed {{ limit }} characters.',
                        ),
                    ]),
                ],
                allowExtraFields: true,
            ),
        );

        $this->validate($payload, $constraint);
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @phpstan-assert list<PollutantResponsePayload> $payload
     *
     * @throws ValidationFailedException
     */
    public function validatePollutants(array $payload): void
    {
        $constraint = new Assert\All(
            constraints: new Collection(
                fields: [
                    'notation' => new Assert\Sequentially([
                        new Assert\NotBlank(
                            message: 'The "notation" field is missing or blank in the EEA pollutant response.',
                        ),
                        new Assert\Type(
                            type: 'string',
                            message: 'The "notation" field in the EEA pollutant response must be a string.',
                        ),
                    ]),
                    'code' => new Assert\Sequentially([
                        new Assert\NotBlank(
                            message: 'The "code" field is missing or blank in the EEA pollutant response.',
                        ),
                        new Assert\Type(
                            type: 'integer',
                            message: 'The "code" field in the EEA pollutant response must be an integer.',
                        ),
                    ]),
                ],
                allowExtraFields: true,
            ),
        );

        $this->validate($payload, $constraint);
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @throws ValidationFailedException
     */
    private function validate(array $payload, Collection|Constraint $constraints): void
    {
        $violations = $this->validator->validate($payload, $constraints);
        if (0 === $violations->count()) {
            return;
        }

        throw new ValidationFailedException(null, $violations);
    }
}
