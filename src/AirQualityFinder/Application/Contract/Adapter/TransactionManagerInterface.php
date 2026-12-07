<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Adapter;

use App\AirQualityFinder\Application\Exception\ApplicationException;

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
}
