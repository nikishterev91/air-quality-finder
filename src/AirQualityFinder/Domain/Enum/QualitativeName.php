<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Enum;

enum QualitativeName: string
{
    case GOOD = 'good';
    case FAIR = 'fair';
    case MODERATE = 'moderate';
    case POOR = 'poor';
    case VERY_POOR = 'very_poor';
    case EXTREMELY_POOR = 'extremely_poor';
}
