<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\EatenMeal;
use App\Entity\PlannedMealItem;
use App\Enum\MealTime;
use App\Model\Week;
use App\Repository\EatenMealRepository;
use App\Repository\PlannedMealItemRepository;

/**
 * Gathers, for every slot (day + meal time) of a week, the planned dishes and the matching journal entry.
 */
class WeekPlanningBuilder
{
    public function __construct(
        private readonly PlannedMealItemRepository $plannedMealItemRepository,
        private readonly EatenMealRepository $eatenMealRepository
    ) {
    }

    /**
     * @return array<string, array<int, array{items: list<PlannedMealItem>, eaten: EatenMeal|null}>> indexed by
     *                                                                                                 Y-m-d date, then by meal time value
     */
    public function build(Week $week): array
    {
        $plannedItems = [];
        foreach ($this->plannedMealItemRepository->findBetween($week->start, $week->end()) as $item) {
            $plannedItems[$this->slotKey($item->getDate(), $item->getTime())][] = $item;
        }

        $eatenMeals = [];
        foreach ($this->eatenMealRepository->findBetween($week->start, $week->end()) as $eatenMeal) {
            $date = $eatenMeal->getDate();
            $time = $eatenMeal->getTime();
            if ($date !== null && $time !== null) {
                $eatenMeals[$this->slotKey($date, $time)] = $eatenMeal;
            }
        }

        $slots = [];
        foreach ($week->days() as $day) {
            foreach (MealTime::cases() as $time) {
                $slotKey = $this->slotKey($day, $time);
                $slots[$day->format('Y-m-d')][$time->value] = [
                    'items' => $plannedItems[$slotKey] ?? [],
                    'eaten' => $eatenMeals[$slotKey] ?? null,
                ];
            }
        }

        return $slots;
    }

    private function slotKey(\DateTimeImmutable $date, MealTime $time): string
    {
        return $date->format('Y-m-d') . '-' . $time->value;
    }
}
