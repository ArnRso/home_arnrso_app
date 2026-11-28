<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EatenMeal;
use App\Enum\MealTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EatenMeal>
 */
class EatenMealRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EatenMeal::class);
    }

    public function findOneBySlot(\DateTimeImmutable $date, MealTime $time): ?EatenMeal
    {
        /** @var EatenMeal|null */
        return $this->createQueryBuilder('m')
            ->andWhere('m.date = :date')
            ->andWhere('m.time = :time')
            ->setParameter('date', $date, Types::DATE_IMMUTABLE)
            ->setParameter('time', $time)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return list<EatenMeal>
     */
    public function findBetween(\DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        /** @var list<EatenMeal> */
        return $this->createQueryBuilder('m')
            ->andWhere('m.date BETWEEN :start AND :end')
            ->setParameter('start', $start, Types::DATE_IMMUTABLE)
            ->setParameter('end', $end, Types::DATE_IMMUTABLE)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<EatenMeal> most recent first
     */
    public function findLatestWithin(?\DateTimeImmutable $from, ?\DateTimeImmutable $to, int $limit): array
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->orderBy('m.date', 'DESC')
            ->addOrderBy('m.time', 'DESC')
            ->setMaxResults($limit);

        if ($from instanceof \DateTimeImmutable) {
            $queryBuilder->andWhere('m.date >= :from')
                ->setParameter('from', $from, Types::DATE_IMMUTABLE);
        }

        if ($to instanceof \DateTimeImmutable) {
            $queryBuilder->andWhere('m.date <= :to')
                ->setParameter('to', $to, Types::DATE_IMMUTABLE);
        }

        /** @var list<EatenMeal> */
        return $queryBuilder->getQuery()
            ->getResult();
    }

    /**
     * @return list<EatenMeal>
     */
    public function findLatest(int $offset, int $limit): array
    {
        /** @var list<EatenMeal> */
        return $this->createQueryBuilder('m')
            ->orderBy('m.date', 'DESC')
            ->addOrderBy('m.time', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
