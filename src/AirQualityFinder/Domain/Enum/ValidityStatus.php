<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Enum;

enum ValidityStatus: string
{
    case VALIDATED = 'validated';

    case PRELIMINARY_UP_TO_DATE = 'preliminary_up_to_date';
}
