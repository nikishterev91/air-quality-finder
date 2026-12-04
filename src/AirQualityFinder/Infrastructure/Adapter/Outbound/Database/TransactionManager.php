<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database;

use App\AirQualityFinder\Application\Contract\Adapter\TransactionManagerInterface;
use App\AirQualityFinder\Domain\Entity\AverageCityAirQuality;
use App\AirQualityFinder\Domain\Entity\ImportRun;
use App\AirQualityFinder\Domain\Entity\Measurement;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Exception\TransactionManagementException;
use Doctrine\ORM\EntityManagerInterface;

final readonly class TransactionManager implements TransactionManagerInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @throws TransactionManagementException
     */
    public function begin(): void
    {
        try {
            $this->entityManager->beginTransaction();
        } catch (\Exception $exception) {
            throw TransactionManagementException::create($exception->getMessage(), $exception);
        }
    }

    /**
     * @throws TransactionManagementException
     */
    public function commit(): void
    {
        try {
            $this->entityManager->commit();
        } catch (\Exception $exception) {
            throw TransactionManagementException::create($exception->getMessage(), $exception);
        }
    }

    /**
     * @throws TransactionManagementException
     */
    public function rollback(): void
    {
        try {
            $this->entityManager->rollback();
        } catch (\Exception $exception) {
            throw TransactionManagementException::create($exception->getMessage(), $exception);
        }
    }

    /**
     * @throws TransactionManagementException
     */
    public function clear(): void
    {
        try {
            $this->entityManager->clear();
        } catch (\Exception $exception) {
            throw TransactionManagementException::create($exception->getMessage(), $exception);
        }
    }

    /**
     * @throws TransactionManagementException
     */
    public function detach(Measurement|AverageCityAirQuality|ImportRun $entity): void
    {
        try {
            $this->entityManager->detach($entity);
        } catch (\Exception $exception) {
            throw TransactionManagementException::create(\sprintf('Unable to detach "%s" entity with id: "%s"', \get_class($entity), $entity->getId()), $exception);
        }
    }
}
