<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Domain\Exception;

use App\AirQualityFinder\Domain\Enum\ImportOperation;
use App\AirQualityFinder\Domain\Enum\ImportStatus;
use App\AirQualityFinder\Domain\Enum\ImportType;

final class InvalidImportRunStateException extends \DomainException
{
    /**
     * @param non-empty-string $action
     */
    public static function notRunning(
        ImportType $type,
        ImportOperation $operation,
        string $action,
        ImportStatus $status,
    ): self {
        return new self(\sprintf(
            'Cannot %s import run of type "%s" for operation "%s": expected status "%s", got "%s".',
            $action,
            $type->value,
            $operation->value,
            ImportStatus::RUNNING->value,
            $status->value,
        ));
    }

    public static function negativeRecordsProcessed(
        ImportType $type,
        ImportOperation $operation,
        int $recordsProcessed,
    ): self {
        return new self(\sprintf(
            'Cannot complete import run of type "%s" for operation "%s": records processed cannot be negative, got "%d".',
            $type->value,
            $operation->value,
            $recordsProcessed,
        ));
    }
}
