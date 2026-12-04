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
 *      countryCode: 'BG',
 *      cityName: non-empty-string
 * }
 * @phpstan-type SamplingPointPayload array{
 *     localid: non-empty-string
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
    public function validateCityPayload(array $payload): void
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
                    'countryName' => new Assert\Sequentially([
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
     * @phpstan-assert list<SamplingPointPayload> $payload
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
                            exactly: 20,
                            exactMessage: 'The "localid" field in the EEA sampling point response must contain exactly 20 characters.',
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
