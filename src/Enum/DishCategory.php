<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Category of a dish component ({@see DishKind::Component}).
 */
enum DishCategory: string
{
    case Protein = 'protein';
    case Vegetable = 'vegetable';
    case Starch = 'starch';
    case Starter = 'starter';
    case Dessert = 'dessert';

    public function getTranslationKey(): string
    {
        return 'dish.category.' . $this->value;
    }
}
