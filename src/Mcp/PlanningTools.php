<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Entity\Dish;
use App\Entity\EatenMeal;
use App\Entity\PlannedMealItem;
use App\Enum\MealTime;
use App\Model\Week;
use App\Service\EatenMealRecorder;
use App\Service\MealPlanner;
use App\Service\WeekPlanningBuilder;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Symfony\Component\Clock\ClockInterface;

class PlanningTools
{
    private const array MEAL_TIMES = ['breakfast', 'lunch', 'dinner'];

    public function __construct(
        private readonly WeekPlanningBuilder $weekPlanningBuilder,
        private readonly MealPlanner $mealPlanner,
        private readonly EatenMealRecorder $eatenMealRecorder,
        private readonly MealPresenter $presenter,
        private readonly ClockInterface $clock
    ) {
    }

    /**
     * @param string|null $date Any day of the wanted week (YYYY-MM-DD), the current week when omitted
     *
     * @return array<string, mixed>
     */
    #[McpTool(
        name: 'get_week_planning',
        description: 'Get the menu planned for a week (Monday to Sunday): for each day and meal time, the planned dishes and whether the meal was recorded as eaten.',
        annotations: new ToolAnnotations(readOnlyHint: true)
    )]
    public function getWeekPlanning(?string $date = null): array
    {
        $week = Week::containing($date === null ? $this->clock->now()->setTime(0, 0) : ToolArguments::date($date));

        $days = [];
        foreach ($this->weekPlanningBuilder->build($week) as $day => $slots) {
            $meals = [];
            foreach (MealTime::cases() as $time) {
                $slot = $slots[$time->value];
                $meals[$time->getKey()] = [
                    'plannedDishes' => array_map(
                        static fn (PlannedMealItem $item): ?string => $item->getDish()
                            ->getName(),
                        $slot['items']
                    ),
                    'eaten' => $slot['eaten'] instanceof EatenMeal ? $this->presenter->eatenMeal($slot['eaten']) : null,
                ];
            }

            $days[] = [
                'date' => $day,
                'weekday' => ToolArguments::date($day)->format('l'),
                'meals' => $meals,
            ];
        }

        return [
            'weekStart' => $week->start->format('Y-m-d'),
            'weekEnd' => $week->end()
                ->format('Y-m-d'),
            'days' => $days,
        ];
    }

    /**
     * @param string        $date     Day of the meal (YYYY-MM-DD)
     * @param string        $mealTime Meal of the day
     * @param array<string> $dishes   Dish names; unknown dishes are added to the catalogue
     *
     * @return array<string, mixed>
     */
    #[McpTool(
        name: 'plan_dishes',
        description: 'Plan one or more dishes for a meal of the weekly menu. Dishes already planned for that meal are kept.',
        annotations: new ToolAnnotations(idempotentHint: true)
    )]
    public function planDishes(
        string $date,
        #[Schema(enum: self::MEAL_TIMES)]
        string $mealTime,
        #[Schema(items: [
            'type' => 'string',
        ], minItems: 1)]
        array $dishes
    ): array {
        $parsedDate = ToolArguments::date($date);
        $time = ToolArguments::mealTime($mealTime);

        $planned = $this->mealPlanner->plan($parsedDate, $time, ToolArguments::dishNames($dishes));

        return [
            'date' => $parsedDate->format('Y-m-d'),
            'mealTime' => $time->getKey(),
            'plannedDishes' => array_map(static fn (Dish $dish): ?string => $dish->getName(), $planned),
        ];
    }

    /**
     * @param string $date     Day of the meal (YYYY-MM-DD)
     * @param string $mealTime Meal of the day
     * @param string $dish     Name of the planned dish to remove
     *
     * @return array<string, mixed>
     */
    #[McpTool(
        name: 'unplan_dish',
        description: 'Remove a dish from a meal of the weekly menu. The dish stays in the catalogue.',
        annotations: new ToolAnnotations(destructiveHint: true, idempotentHint: true)
    )]
    public function unplanDish(
        string $date,
        #[Schema(enum: self::MEAL_TIMES)]
        string $mealTime,
        string $dish
    ): array {
        $parsedDate = ToolArguments::date($date);
        $time = ToolArguments::mealTime($mealTime);

        if (! $this->mealPlanner->unplan($parsedDate, $time, $dish)) {
            throw new ToolCallException(sprintf(
                '"%s" is not planned for %s on %s.',
                $dish,
                $time->getKey(),
                $parsedDate->format('Y-m-d')
            ));
        }

        return [
            'removed' => $dish,
            'date' => $parsedDate->format('Y-m-d'),
            'mealTime' => $time->getKey(),
        ];
    }

    /**
     * @param string $date     Day of the meal (YYYY-MM-DD)
     * @param string $mealTime Meal of the day
     *
     * @return array<string, mixed>
     */
    #[McpTool(
        name: 'mark_planned_meal_as_eaten',
        description: 'Record the dishes planned for a meal in the journal of eaten meals, merging them into an existing journal entry for that meal.',
        annotations: new ToolAnnotations(idempotentHint: true)
    )]
    public function markPlannedMealAsEaten(
        string $date,
        #[Schema(enum: self::MEAL_TIMES)]
        string $mealTime
    ): array {
        $parsedDate = ToolArguments::date($date);
        $time = ToolArguments::mealTime($mealTime);

        $eatenMeal = $this->eatenMealRecorder->recordPlannedSlot($parsedDate, $time) ?? throw new ToolCallException(
            sprintf('Nothing is planned for %s on %s.', $time->getKey(), $parsedDate->format('Y-m-d'))
        );

        return $this->presenter->eatenMeal($eatenMeal);
    }
}
