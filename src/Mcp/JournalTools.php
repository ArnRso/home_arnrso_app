<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Repository\EatenMealRepository;
use App\Service\DishResolver;
use App\Service\EatenMealRecorder;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;

class JournalTools
{
    public function __construct(
        private readonly EatenMealRepository $eatenMealRepository,
        private readonly EatenMealRecorder $eatenMealRecorder,
        private readonly DishResolver $dishResolver,
        private readonly MealPresenter $presenter
    ) {
    }

    /**
     * @param string|null $from  First day included (YYYY-MM-DD)
     * @param string|null $to    Last day included (YYYY-MM-DD)
     * @param int         $limit Maximum number of meals returned, most recent first
     *
     * @return array{meals: list<array<string, mixed>>}
     */
    #[McpTool(
        name: 'list_eaten_meals',
        description: 'List the meals recorded in the journal of eaten meals, most recent first.',
        annotations: new ToolAnnotations(readOnlyHint: true)
    )]
    public function listEatenMeals(
        ?string $from = null,
        ?string $to = null,
        #[Schema(minimum: 1, maximum: 200)]
        int $limit = 30
    ): array {
        $eatenMeals = $this->eatenMealRepository->findLatestWithin(
            $from === null ? null : ToolArguments::date($from),
            $to === null ? null : ToolArguments::date($to),
            max(1, min(200, $limit))
        );

        return [
            'meals' => array_map($this->presenter->eatenMeal(...), $eatenMeals),
        ];
    }

    /**
     * @param string        $date     Day of the meal (YYYY-MM-DD)
     * @param string        $mealTime Meal of the day
     * @param array<string> $dishes   Dish names; unknown dishes are added to the catalogue
     * @param string|null   $notes    Free notes, replacing the previous ones when given
     *
     * @return array<string, mixed>
     */
    #[McpTool(
        name: 'log_eaten_meal',
        description: 'Record what was eaten for a meal in the journal, independently from the planning. There is one journal entry per day and meal time: dishes are added to the existing entry if any.'
    )]
    public function logEatenMeal(
        string $date,
        #[Schema(enum: ['breakfast', 'lunch', 'dinner'])]
        string $mealTime,
        #[Schema(items: [
            'type' => 'string',
        ], minItems: 1)]
        array $dishes,
        ?string $notes = null
    ): array {
        $parsedDate = ToolArguments::date($date);
        $time = ToolArguments::mealTime($mealTime);

        $resolvedDishes = array_map(
            $this->dishResolver->resolve(...),
            $this->dishResolver->uniqueNames(ToolArguments::dishNames($dishes))
        );

        return $this->presenter->eatenMeal(
            $this->eatenMealRecorder->record($parsedDate, $time, $resolvedDishes, $notes)
        );
    }
}
