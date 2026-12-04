<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Adapter;

use App\AirQualityFinder\Application\Exception\ApplicationException;
use App\AirQualityFinder\Domain\Entity\AverageCityAirQuality;
use App\AirQualityFinder\Domain\Entity\ImportRun;
use App\AirQualityFinder\Domain\Entity\Measurement;

interface TransactionManagerInterface
{
    /**
     * @throws ApplicationException
     */
    public function begin(): void;

    /**
     * @throws ApplicationException
     */
    public function commit(): void;

    /**
     * @throws ApplicationException
     */
    public function rollback(): void;

    /**
     * @throws ApplicationException
     */
    public function clear(): void;

    /**
     * @throws ApplicationException
     */
    public function detach(Measurement|AverageCityAirQuality|ImportRun $entity): void;
}
