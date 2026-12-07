<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Repository;

use App\AirQualityFinder\Application\Contract\Adapter\SamplingPointRepositoryInterface;
use App\AirQualityFinder\Application\DTO\Result\ExistingSamplingPoints;
use App\AirQualityFinder\Application\DTO\Result\SamplingPointReferences;
use App\AirQualityFinder\Domain\Entity\SamplingPoint;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Mapper\SamplingPointRepositoryMapper;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Ramsey\Uuid\UuidInterface;

/**
 * @extends ServiceEntityRepository<SamplingPoint>
 *
 * @phpstan-type SamplingPointReferenceData array{
 *     city_name: non-empty-string,
 *     external_id: non-empty-string,
 *     sampling_point_id: UuidInterface
 * }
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

    public function getReferenceData(): SamplingPointReferences
    {
        /** @var list<SamplingPointReferenceData> $references */
        $references = $this->createQueryBuilder('sp')
            ->select(
                'c.name AS city_name',
                'sp.externalId AS external_id',
                'sp.id AS sampling_point_id',
            )
            ->innerJoin('sp.city', 'c')
            ->getQuery()
            ->getArrayResult();

        return SamplingPointRepositoryMapper::mapReferenceData($references);
    }

    public function findByReference(SamplingPointReferences $reference): ExistingSamplingPoints
    {
        /** @var list<SamplingPoint> $samplingPoints */
        $samplingPoints = $this->createQueryBuilder('sp')
            ->where('sp.id IN (:ids)')
            ->setParameter('ids', $reference->getIds())
            ->getQuery()
            ->getResult();

        return SamplingPointRepositoryMapper::mapSamplingPoints($samplingPoints);
    }
}
