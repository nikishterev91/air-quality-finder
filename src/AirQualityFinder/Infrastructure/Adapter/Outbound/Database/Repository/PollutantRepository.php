<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Repository;

use App\AirQualityFinder\Application\Contract\Adapter\PollutantRepositoryInterface;
use App\AirQualityFinder\Domain\Entity\Pollutant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Pollutant>
 */
final class PollutantRepository extends ServiceEntityRepository implements PollutantRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Pollutant::class);
    }

    /**
     * @return list<Pollutant>
     */
    public function findAll(): array
    {
        /** @var list<Pollutant> $pollutants */
        $pollutants = $this->createQueryBuilder('p')
            ->getQuery()
            ->getResult();

        return $pollutants;
    }

    /**
     * @return list<non-empty-string>
     */
    public function findAllExternalIds(): array
    {
        /** @var list<non-empty-string> $externalIds */
        $externalIds = $this->createQueryBuilder('p')
            ->select('p.externalId')
            ->getQuery()
            ->getSingleColumnResult();

        return $externalIds;
    }
}
