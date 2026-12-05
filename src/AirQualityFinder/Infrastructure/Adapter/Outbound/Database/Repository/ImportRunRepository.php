<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Repository;

use App\AirQualityFinder\Application\Contract\Adapter\ImportRunRepositoryInterface;
use App\AirQualityFinder\Application\Exception\DatabaseAccessRepositoryException;
use App\AirQualityFinder\Domain\Entity\ImportRun;
use App\AirQualityFinder\Domain\Enum\ImportOperation;
use App\AirQualityFinder\Domain\Enum\ImportStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ImportRun>
 */
final class ImportRunRepository extends ServiceEntityRepository implements ImportRunRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ImportRun::class);
    }

    /**
     * @throws DatabaseAccessRepositoryException
     */
    public function findLatestRequestedTo(ImportOperation $operation, ImportStatus $status): ?\DateTimeImmutable
    {
        try {
            /** @var \DateTimeImmutable|null $date */
            $date = $this->createQueryBuilder('ir')
                ->select('ir.requestedTo')
                ->where('ir.operation = :operation')
                ->andWhere('ir.status = :status')
                ->setParameter('operation', $operation)
                ->setParameter('status', $status)
                ->orderBy('ir.requestedTo', 'DESC')
                ->getQuery()
                ->getOneOrNullResult();
        } catch (NonUniqueResultException $exception) {
            throw DatabaseAccessRepositoryException::create(\sprintf('Unable to retrieve the latest import period for operation "%s" and status "%s": multiple records matched the query', $operation->value, $status->value), $exception);
        }

        return $date;
    }
}
