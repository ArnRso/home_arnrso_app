<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Dish;
use App\Entity\PlannedMealItem;
use App\Enum\MealTime;
use App\Repository\DishRepository;
use App\Repository\PlannedMealItemRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Adds and removes dishes in the slots of the weekly planning.
 */
class MealPlanner
{
    public function __construct(
        private readonly DishResolver $dishResolver,
        private readonly DishRepository $dishRepository,
        private readonly PlannedMealItemRepository $plannedMealItemRepository,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Unknown dishes are created; dishes already planned in the slot are left untouched.
     *
     * @param list<string> $dishNames
     *
     * @return list<Dish> the dishes of the request, whether newly planned or not
     */
    public function plan(\DateTimeImmutable $date, MealTime $time, array $dishNames): array
    {
        $dishes = [];
        foreach ($this->dishResolver->uniqueNames($dishNames) as $dishName) {
            $dish = $this->dishResolver->resolve($dishName);

            if ($dish->getId() === null || ! $this->findItem($date, $time, $dish) instanceof PlannedMealItem) {
                $this->entityManager->persist(new PlannedMealItem($date, $time, $dish));
            }

            $dishes[] = $dish;
        }

        $this->entityManager->flush();

        return $dishes;
    }

    /**
     * Returns false when the dish is not planned in that slot.
     */
    public function unplan(\DateTimeImmutable $date, MealTime $time, string $dishName): bool
    {
        $dish = $this->dishRepository->findOneByNameInsensitive(trim($dishName));
        $item = $dish instanceof Dish ? $this->findItem($date, $time, $dish) : null;

        if (! $item instanceof PlannedMealItem) {
            return false;
        }

        $this->entityManager->remove($item);
        $this->entityManager->flush();

        return true;
    }

    private function findItem(\DateTimeImmutable $date, MealTime $time, Dish $dish): ?PlannedMealItem
    {
        return $this->plannedMealItemRepository->findOneBy([
            'date' => $date,
            'time' => $time,
            'dish' => $dish,
        ]);
    }
}
