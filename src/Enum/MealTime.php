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

    public static function tryFromKey(string $key): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->getKey() === strtolower(trim($key))) {
                return $case;
            }
        }

        return null;
    }

    /**
     * Stable lowercase identifier ("breakfast", "lunch", "dinner") used outside the database.
     */
    public function getKey(): string
    {
        return strtolower($this->name);
    }

    public function getTranslationKey(): string
    {
        return 'meal.time.' . $this->getKey();
    }
}
