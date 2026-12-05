<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Service;

use App\AirQualityFinder\Application\DTO\Input\ObservationImportRequest;

interface ObservationImporterInterface
{
    public function import(ObservationImportRequest $importRequest): int;
}
