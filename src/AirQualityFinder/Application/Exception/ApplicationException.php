<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Exception;

class ApplicationException extends \Exception
{
    final protected function __construct(string $message, ?\Exception $previous = null)
    {
        parent::__construct(message: $message, previous: $previous);
    }

    public static function create(string $message, ?\Exception $previous = null): static
    {
        return new static($message, $previous);
    }
}
