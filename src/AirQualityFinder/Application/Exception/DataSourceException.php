<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Exception;

class DataSourceException extends \RuntimeException
{
    final protected function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct(message: $message, previous: $previous);
    }

    public static function create(string $message, ?\Throwable $previous = null): static
    {
        return new static($message, $previous);
    }
}
