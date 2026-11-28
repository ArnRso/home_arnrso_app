<?php

declare(strict_types=1);

namespace App\Enum;

enum DishCategory: string
{
    case Starter = 'starter';
    case Main = 'main';
    case Side = 'side';
    case Dessert = 'dessert';

    public function getTranslationKey(): string
    {
        return 'dish.category.' . $this->value;
    }
}
