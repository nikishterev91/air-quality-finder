<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\DTO\Input;

use App\AirQualityFinder\Application\Exception\RequestedDateNotDefinedException;
use App\AirQualityFinder\Domain\Enum\ImportOperation;
use App\AirQualityFinder\Domain\Enum\ImportType;
use App\AirQualityFinder\Domain\Enum\TemporalGranularity;

final readonly class ExecutionContext
{
    private ?\DateTimeImmutable $requestedFrom;

    private ?\DateTimeImmutable $requestedTo;

    private function __construct(
        public ImportType $type,
        public ImportOperation $operation,
        public TemporalGranularity $granularity,
        ?\DateTimeImmutable $requestedFrom,
        ?\DateTimeImmutable $requestedTo,
    ) {
        $this->requestedFrom = $requestedFrom;
        $this->requestedTo = $requestedTo;
    }

    public static function create(
        ImportType $type,
        ImportOperation $operation,
        TemporalGranularity $granularity,
        ?\DateTimeImmutable $requestedFrom,
        ?\DateTimeImmutable $requestedTo,
    ): self {
        return new self($type, $operation, $granularity, $requestedFrom, $requestedTo);
    }

    /**
     * @throws RequestedDateNotDefinedException
     */
    public function getPeriodStart(): \DateTimeImmutable
    {
        if (null === $this->requestedFrom) {
            throw RequestedDateNotDefinedException::create('Cannot retrieve the requested start date during observation importing because it has not been specified.');
        }

        return $this->requestedFrom;
    }

    /**
     * @throws RequestedDateNotDefinedException
     */
    public function getPeriodEnd(): \DateTimeImmutable
    {
        if (null === $this->requestedTo) {
            throw RequestedDateNotDefinedException::create('Cannot retrieve the requested end date during observation importing because it has not been specified.');
        }

        return $this->requestedTo;
    }
}
