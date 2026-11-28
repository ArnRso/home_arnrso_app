<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Entity\Dish;
use App\Entity\EatenMeal;

/**
 * Shapes the meal entities into the plain arrays returned by the MCP tools.
 */
class MealPresenter
{
    /**
     * @return array{id: int|null, name: string|null, kind: string|null, category: string|null, notes: string|null}
     */
    public function dish(Dish $dish): array
    {
        return [
            'id' => $dish->getId(),
            'name' => $dish->getName(),
            'kind' => $dish->getKind()?->value,
            'category' => $dish->getCategory()?->value,
            'notes' => $dish->getNotes(),
        ];
    }

    /**
     * @return array{id: int|null, date: string|null, mealTime: string|null, dishes: list<string|null>, notes: string|null}
     */
    public function eatenMeal(EatenMeal $eatenMeal): array
    {
        $dishNames = $eatenMeal->getDishes()
            ->map(static fn (Dish $dish): ?string => $dish->getName())
            ->getValues();
        sort($dishNames);

        return [
            'id' => $eatenMeal->getId(),
            'date' => $eatenMeal->getDate()?->format('Y-m-d'),
            'mealTime' => $eatenMeal->getTime()?->getKey(),
            'dishes' => $dishNames,
            'notes' => $eatenMeal->getNotes(),
        ];
    }
}
