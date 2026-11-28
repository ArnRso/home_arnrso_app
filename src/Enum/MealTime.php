<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Backed by integers so that meals of a same day sort chronologically in the database.
 */
enum MealTime: int
{
    case Breakfast = 1;
    case Lunch = 2;
    case Dinner = 3;

    public function getTranslationKey(): string
    {
        return 'meal.time.' . strtolower($this->name);
    }
}
