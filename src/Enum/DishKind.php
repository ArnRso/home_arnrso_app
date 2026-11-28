<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * A dish is either a whole meal on its own (lasagna, couscous…) or a component combined with others in a meal
 * (meat + vegetables…).
 */
enum DishKind: string
{
    case Complete = 'complete';
    case Component = 'component';

    public function getTranslationKey(): string
    {
        return 'dish.kind.' . $this->value;
    }
}
