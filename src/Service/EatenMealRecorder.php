<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\EatenMeal;
use App\Enum\MealTime;
use App\Repository\EatenMealRepository;
use App\Repository\PlannedMealItemRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Copies a planned meal slot into the journal of eaten meals.
 */
class EatenMealRecorder
{
    public function __construct(
        private readonly PlannedMealItemRepository $plannedMealItemRepository,
        private readonly EatenMealRepository $eatenMealRepository,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Dishes are merged into the journal entry when one already exists for that slot.
     * Returns null when nothing is planned for the slot.
     */
    public function recordPlannedSlot(\DateTimeImmutable $date, MealTime $time): ?EatenMeal
    {
        $plannedItems = $this->plannedMealItemRepository->findBySlot($date, $time);
        if ($plannedItems === []) {
            return null;
        }

        $eatenMeal = $this->eatenMealRepository->findOneBySlot($date, $time);
        if (! $eatenMeal instanceof EatenMeal) {
            $eatenMeal = new EatenMeal();
            $eatenMeal->setDate($date);
            $eatenMeal->setTime($time);
            $this->entityManager->persist($eatenMeal);
        }

        foreach ($plannedItems as $plannedItem) {
            $eatenMeal->addDish($plannedItem->getDish());
        }

        $this->entityManager->flush();

        return $eatenMeal;
    }
}
