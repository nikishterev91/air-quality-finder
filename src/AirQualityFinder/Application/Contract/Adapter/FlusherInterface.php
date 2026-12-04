<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Application\Contract\Adapter;

use App\AirQualityFinder\Application\Exception\ApplicationException;

interface FlusherInterface
{
    /**
     * @throws ApplicationException
     */
    public function persist(object $entity): void;

    /**
     * @throws ApplicationException
     */
    public function flush(): void;
}
