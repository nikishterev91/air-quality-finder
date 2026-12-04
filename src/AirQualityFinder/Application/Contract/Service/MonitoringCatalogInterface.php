<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Service;

interface MonitoringCatalogInterface
{
    public function synchronize(): void;
}
