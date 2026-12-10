<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Enum;

enum ImportStatus: string
{
    case RUNNING = 'running';
    case COMPLETED = 'completed';
    case FAILED = 'failed';
}
