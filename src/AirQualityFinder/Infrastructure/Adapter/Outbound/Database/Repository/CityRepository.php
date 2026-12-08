<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Repository;

use App\AirQualityFinder\Application\Contract\Adapter\CityRepositoryInterface;
use App\AirQualityFinder\Application\DTO\Result\ExistingCities;
use App\AirQualityFinder\Domain\Entity\City;
use App\AirQualityFinder\Infrastructure\Adapter\Outbound\Database\Mapper\CityRepositoryMapper;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<City>
 */
final class CityRepository extends ServiceEntityRepository implements CityRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, City::class);
    }

    public function fetchAll(): ExistingCities
    {
        /** @var list<City> $cities */
        $cities = $this->createQueryBuilder('c')
            ->getQuery()
            ->getResult();

        return CityRepositoryMapper::map($cities);
    }
}
