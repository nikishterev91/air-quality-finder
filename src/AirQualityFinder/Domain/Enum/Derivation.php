<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Enum;

enum Derivation: string
{
    case REPORTED = 'reported';

    case CALCULATED = 'calculated';

    case MODELLED = 'modelled';
}
