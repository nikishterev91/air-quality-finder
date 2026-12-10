<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Inbound\Http;

use App\AirQualityFinder\Infrastructure\Utilities\Validation\AirQualitySearchPeriodConstraint;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * @phpstan-type AirQualitySearchData array{
 *     from_date: non-empty-string,
 *     to_date: non-empty-string
 * }
 */
final readonly class AirQualityValidator
{
    public function __construct(
        private ValidatorInterface $validator,
    ) {
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @phpstan-assert AirQualitySearchData $payload
     *
     * @throws ValidationFailedException
     */
    public function validateSearchPeriod(array $payload): void
    {
        $constraints = new Assert\Sequentially([
            new Collection(
                fields: [
                    'from_date' => new Assert\Sequentially([
                        new Assert\NotBlank(
                            message: 'The search start date must not be empty.',
                        ),
                        new Assert\Date(
                            message: 'The search start date must be a valid date.',
                        ),
                    ]),
                    'to_date' => new Assert\Sequentially([
                        new Assert\NotBlank(
                            message: 'The search end date must not be empty.',
                        ),
                        new Assert\Date(
                            message: 'The search end date must be a valid date.',
                        ),
                    ]),
                ],
                extraFieldsMessage: 'Only "from_date" and "to_date" fields are allowed.',
                missingFieldsMessage: 'Both "from_date" and "to_date" fields are required.',
            ),
            new AirQualitySearchPeriodConstraint(),
        ]);

        $this->validate($payload, $constraints);
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @throws ValidationFailedException
     */
    private function validate(array $payload, Constraint $constraints): void
    {
        $violations = $this->validator->validate($payload, $constraints);

        if (0 === $violations->count()) {
            return;
        }

        throw new ValidationFailedException(null, $violations);
    }
}
