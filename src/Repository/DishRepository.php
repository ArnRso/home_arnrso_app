<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Dish;
use App\Enum\DishKind;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Dish>
 */
class DishRepository extends ServiceEntityRepository
{
    public const string SORT_NAME = 'name';

    public const string SORT_LAST_EATEN = 'last_eaten';

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Dish::class);
    }

    public function findOneByNameInsensitive(string $name): ?Dish
    {
        /** @var Dish|null */
        return $this->createQueryBuilder('d')
            ->andWhere('LOWER(d.name) = LOWER(:name)')
            ->setParameter('name', $name)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return list<Dish>
     */
    public function findAllOrderedByName(): array
    {
        /** @var list<Dish> */
        return $this->findBy([], [
            'name' => 'ASC',
        ]);
    }

    /**
     * Sorting by last eaten date puts never-eaten dishes first, then the ones not eaten for the longest time,
     * which is what helps picking ideas while planning.
     *
     * @return list<array{dish: Dish, eatenCount: int, lastEatenOn: string|null}>
     */
    public function findAllWithStats(string $sort = self::SORT_NAME, ?DishKind $kind = null): array
    {
        $queryBuilder = $this->createQueryBuilder('d')
            ->select('d AS dish', 'COUNT(m.id) AS eatenCount', 'MAX(m.date) AS lastEatenOn')
            ->leftJoin('d.eatenMeals', 'm')
            ->groupBy('d.id');

        if ($kind instanceof DishKind) {
            $queryBuilder->andWhere('d.kind = :kind')
                ->setParameter('kind', $kind);
        }

        if ($sort === self::SORT_LAST_EATEN) {
            $queryBuilder->orderBy('lastEatenOn', 'ASC');
        }

        $queryBuilder->addOrderBy('d.name', 'ASC');

        /** @var list<array{dish: Dish, eatenCount: int|string, lastEatenOn: string|null}> $rows */
        $rows = $queryBuilder->getQuery()
            ->getResult();

        return array_map(static fn (array $row): array => [
            'dish' => $row['dish'],
            'eatenCount' => (int) $row['eatenCount'],
            'lastEatenOn' => $row['lastEatenOn'],
        ], $rows);
    }
}
