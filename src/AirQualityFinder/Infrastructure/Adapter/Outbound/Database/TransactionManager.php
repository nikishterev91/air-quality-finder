<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database;

use App\AirQualityFinder\Application\Contract\Adapter\TransactionManagerInterface;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Exception\TransactionManagementException;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;

final readonly class TransactionManager implements TransactionManagerInterface
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    /**
     * @throws TransactionManagementException
     */
    public function begin(): void
    {
        try {
            $this->connection->beginTransaction();
        } catch (Exception  $exception) {
            throw TransactionManagementException::create($exception->getMessage(), $exception);
        }
    }

    /**
     * @throws TransactionManagementException
     */
    public function commit(): void
    {
        try {
            $this->connection->commit();
        } catch (Exception $exception) {
            throw TransactionManagementException::create($exception->getMessage(), $exception);
        }
    }

    /**
     * @throws TransactionManagementException
     */
    public function rollback(): void
    {
        try {
            $this->connection->rollback();
        } catch (Exception $exception) {
            throw TransactionManagementException::create($exception->getMessage(), $exception);
        }
    }
}
