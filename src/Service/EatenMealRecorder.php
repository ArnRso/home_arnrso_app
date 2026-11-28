<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Dish;
use App\Entity\EatenMeal;
use App\Entity\PlannedMealItem;
use App\Enum\MealTime;
use App\Repository\EatenMealRepository;
use App\Repository\PlannedMealItemRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Records meals in the journal of eaten meals.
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
     * Copies a planned slot into the journal. Returns null when nothing is planned for the slot.
     */
    public function recordPlannedSlot(\DateTimeImmutable $date, MealTime $time): ?EatenMeal
    {
        $plannedItems = $this->plannedMealItemRepository->findBySlot($date, $time);
        if ($plannedItems === []) {
            return null;
        }

        return $this->record(
            $date,
            $time,
            array_map(static fn (PlannedMealItem $item): Dish => $item->getDish(), $plannedItems)
        );
    }

    /**
     * There is a single journal entry per slot: dishes are merged into it when it already exists,
     * and the notes replace the previous ones only when given.
     *
     * @param list<Dish> $dishes
     */
    public function record(\DateTimeImmutable $date, MealTime $time, array $dishes, ?string $notes = null): EatenMeal
    {
        $eatenMeal = $this->eatenMealRepository->findOneBySlot($date, $time);
        if (! $eatenMeal instanceof EatenMeal) {
            $eatenMeal = new EatenMeal();
            $eatenMeal->setDate($date);
            $eatenMeal->setTime($time);
            $this->entityManager->persist($eatenMeal);
        }

        foreach ($dishes as $dish) {
            $eatenMeal->addDish($dish);
        }

        if ($notes !== null) {
            $eatenMeal->setNotes($notes);
        }

        $this->entityManager->flush();

        return $eatenMeal;
    }
}
