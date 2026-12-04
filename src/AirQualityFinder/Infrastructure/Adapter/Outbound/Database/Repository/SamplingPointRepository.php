<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Repository;

use App\AirQualityFinder\Application\Contract\Adapter\SamplingPointRepositoryInterface;
use App\AirQualityFinder\Domain\Entity\SamplingPoint;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SamplingPoint>
 */
final class SamplingPointRepository extends ServiceEntityRepository implements SamplingPointRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SamplingPoint::class);
    }

    /**
     * @return list<non-empty-string>
     */
    public function findAllExternalIds(): array
    {
        /** @var list<non-empty-string> $externalIds */
        $externalIds = $this->createQueryBuilder('sp')
            ->select('sp.externalId')
            ->getQuery()
            ->getSingleColumnResult();

        return $externalIds;
    }
}
