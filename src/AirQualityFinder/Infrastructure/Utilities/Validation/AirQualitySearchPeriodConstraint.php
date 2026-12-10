<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Utilities\Validation;

use App\AirQualityFinder\Application\Utilities\Date;
use App\AirQualityFinder\Infrastructure\Adapter\Inbound\Http\AirQualityValidator;
use App\AirQualityFinder\Infrastructure\Utilities\DateConverter;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Constraints\Compound;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * @phpstan-import-type AirQualitySearchData from AirQualityValidator
 */
#[\Attribute]
final class AirQualitySearchPeriodConstraint extends Compound
{
    /**
     * @param array<string, mixed> $options
     *
     * @return Constraint[]
     */
    protected function getConstraints(array $options): array
    {
        return [
            /**
             * The callback assumes that the payload keys exist and that both values
             * have already passed NotBlank and Date validation.
             *
             * @param AirQualitySearchData $value
             */
            new Assert\Callback(static function (array $value, ExecutionContextInterface $context): void {
                /** @var AirQualitySearchData $value */
                $searchStart = DateConverter::fromString($value['from_date'], 'UTC');
                $searchEnd = DateConverter::fromString($value['to_date'], 'UTC');

                if ($searchStart > $searchEnd) {
                    $context->buildViolation(
                        'The start date must be earlier than or equal to the end date.'
                    )
                        ->atPath('[from_date]')
                        ->addViolation();
                }

                $now = Date::now();
                $earliestAllowedDate = $now->subMonths(36);

                if ($searchStart < $earliestAllowedDate) {
                    $context->buildViolation(
                        'The start date cannot be more than 36 months in the past.'
                    )
                        ->atPath('[from_date]')
                        ->addViolation();
                }
            }),
        ];
    }
}
