<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Utilities;

use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * @phpstan-type ValidationErrorPayload list<array{
 *     field: string,
 *     message: string
 * }>
 */
final readonly class ViolationListFormatter
{
    /**
     * @return ValidationErrorPayload
     */
    public static function format(ConstraintViolationListInterface $violations): array
    {
        $errors = [];

        foreach ($violations as $violation) {
            $errors[] = [
                'field' => $violation->getPropertyPath(),
                'message' => (string) $violation->getMessage(),
            ];
        }

        return $errors;
    }
}
