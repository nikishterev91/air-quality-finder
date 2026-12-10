<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Payload;

final readonly class AirQualityPeriod
{
    private function __construct(
        public \DateTimeInterface $startDate,
        public \DateTimeInterface $endDate,
    ) {
    }

    public static function create(\DateTimeInterface $startDate, \DateTimeInterface $endDate): self
    {
        return new self($startDate, $endDate);
    }
}
