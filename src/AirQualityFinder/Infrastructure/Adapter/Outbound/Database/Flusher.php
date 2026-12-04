<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database;

use App\AirQualityFinder\Application\Contract\Adapter\FlusherInterface;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Exception\FlushException;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Exception\PersistException;
use Doctrine\ORM\EntityManagerInterface;

final readonly class Flusher implements FlusherInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @throws PersistException
     */
    public function persist(object $entity): void
    {
        try {
            $this->entityManager->persist($entity);
        } catch (\Exception $exception) {
            throw PersistException::create(\sprintf('Could not persist entity: %s', \get_class($entity)), $exception);
        }
    }

    /**
     * @throws FlushException
     */
    public function flush(): void
    {
        try {
            $this->entityManager->flush();
        } catch (\Exception $exception) {
            throw FlushException::create('Could not flush', $exception);
        }
    }
}
