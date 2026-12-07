<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\DataSource\Eea\Exception;

use App\AirQualityFinder\Application\Exception\DataSourceException;

final class InvalidPollutantExternalIdException extends DataSourceException
{
}
