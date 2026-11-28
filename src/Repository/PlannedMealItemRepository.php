<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Dish;
use App\Entity\PlannedMealItem;
use App\Enum\MealTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PlannedMealItem>
 */
class PlannedMealItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PlannedMealItem::class);
    }

    /**
     * @return list<PlannedMealItem>
     */
    public function findBetween(\DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        /** @var list<PlannedMealItem> */
        return $this->createQueryBuilder('p')
            ->addSelect('d')
            ->innerJoin('p.dish', 'd')
            ->andWhere('p.date BETWEEN :start AND :end')
            ->setParameter('start', $start, Types::DATE_IMMUTABLE)
            ->setParameter('end', $end, Types::DATE_IMMUTABLE)
            ->orderBy('p.date', 'ASC')
            ->addOrderBy('p.time', 'ASC')
            ->addOrderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<PlannedMealItem>
     */
    public function findBySlot(\DateTimeImmutable $date, MealTime $time): array
    {
        /** @var list<PlannedMealItem> */
        return $this->createQueryBuilder('p')
            ->addSelect('d')
            ->innerJoin('p.dish', 'd')
            ->andWhere('p.date = :date')
            ->andWhere('p.time = :time')
            ->setParameter('date', $date, Types::DATE_IMMUTABLE)
            ->setParameter('time', $time)
            ->orderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * SQLite does not enforce foreign keys by default, so the ON DELETE CASCADE cannot be relied upon.
     */
    public function deleteByDish(Dish $dish): void
    {
        $this->createQueryBuilder('p')
            ->delete()
            ->andWhere('p.dish = :dish')
            ->setParameter('dish', $dish)
            ->getQuery()
            ->execute();
    }
}
