<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Repository;

use App\AirQualityFinder\Application\Contract\Adapter\ImportRunRepositoryInterface;
use App\AirQualityFinder\Domain\Entity\ImportRun;
use App\AirQualityFinder\Domain\Enum\ImportOperation;
use App\AirQualityFinder\Domain\Enum\ImportStatus;
use App\AirQualityFinder\Infrastructure\Utilities\DateConverter;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\AbstractQuery;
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

    public function findLatestByCriteria(ImportOperation $operation, ImportStatus $status): ?\DateTimeImmutable
    {
        /** @var string|null $date */
        $date = $this->createQueryBuilder('ir')
            ->select('ir.requestedFrom')
            ->where('ir.operation = :operation')
            ->andWhere('ir.status = :status')
            ->setParameter('operation', $operation)
            ->setParameter('status', $status)
            ->orderBy('ir.requestedTo', \SortDirection::Descending)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult(AbstractQuery::HYDRATE_SINGLE_SCALAR);

        return null !== $date
            ? DateConverter::fromString($date, 'UTC')
            : null;
    }
}
