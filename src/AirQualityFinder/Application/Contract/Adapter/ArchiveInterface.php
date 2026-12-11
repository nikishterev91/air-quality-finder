<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Adapter;

use App\AirQualityFinder\Application\Exception\ArchivingException;

interface ArchiveInterface
{
    /**
     * @throws ArchivingException
     */
    public function archiveMeasurements(string $before): int;

    /**
     * @throws ArchivingException
     */
    public function archiveAverages(string $before): int;
}
