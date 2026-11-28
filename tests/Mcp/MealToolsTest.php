<?php

declare(strict_types=1);

namespace App\Tests\Mcp;

use App\Enum\DishCategory;
use App\Enum\MealTime;
use App\Mcp\DishTools;
use App\Mcp\JournalTools;
use App\Mcp\PlanningTools;
use App\Tests\Traits\MealTestTrait;
use Mcp\Exception\ToolCallException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class MealToolsTest extends KernelTestCase
{
    use MealTestTrait;

    public function testCreateDishHandlesKindsAndCategories(): void
    {
        $tools = $this->getDishTools();

        $complete = $tools->createDish('Tools Hachis parmentier', 'complete', 'protein');
        $this->assertSame('complete', $complete['kind']);
        $this->assertNull($complete['category']);

        $component = $tools->createDish('Tools Poulet rôti', 'component', 'protein', 'Le dimanche');
        $this->assertSame('component', $component['kind']);
        $this->assertSame('protein', $component['category']);
        $this->assertSame('Le dimanche', $component['notes']);
    }

    public function testCreateComponentWithoutCategoryFails(): void
    {
        $this->expectException(ToolCallException::class);
        $this->expectExceptionMessage('category');

        $this->getDishTools()
            ->createDish('Tools Sans catégorie', 'component');
    }

    public function testCreateDishWithDuplicateNameFails(): void
    {
        $this->createTestDish('Tools Doublon');

        $this->expectException(ToolCallException::class);

        $this->getDishTools()
            ->createDish('Tools Doublon');
    }

    public function testUpdateDish(): void
    {
        $dish = $this->createTestDish('Tools Carottes');

        $updated = $this->getDishTools()
            ->updateDish((int) $dish->getId(), 'Tools Carottes râpées', 'component', 'vegetable', 'Avec du citron');

        $this->assertSame('Tools Carottes râpées', $updated['name']);
        $this->assertSame('vegetable', $updated['category']);
        $this->assertSame('Avec du citron', $updated['notes']);

        $cleared = $this->getDishTools()
            ->updateDish((int) $dish->getId(), notes: '');
        $this->assertNull($cleared['notes']);
    }

    public function testListDishesFiltersByKindAndSearch(): void
    {
        $this->createTestDish('Tools Liste Ratatouille', DishCategory::Vegetable);
        $this->createTestDish('Tools Liste Paella');

        $result = $this->getDishTools()
            ->listDishes('tools liste', kind: 'component');

        $this->assertSame(['Tools Liste Ratatouille'], array_column($result['dishes'], 'name'));
        $this->assertSame(0, $result['dishes'][0]['eatenCount']);
    }

    public function testGetWeekPlanningDescribesEverySlot(): void
    {
        $dish = $this->createTestDish('Tools Planning Pizza');
        $this->createTestPlannedItem('2025-11-05', MealTime::Dinner, $dish);
        $this->createTestEatenMeal('2025-11-05', MealTime::Dinner, $dish);

        $planning = $this->getPlanningTools()
            ->getWeekPlanning('2025-11-07');

        $this->assertSame('2025-11-03', $planning['weekStart']);
        $this->assertSame('2025-11-09', $planning['weekEnd']);
        $this->assertCount(7, $planning['days']);

        $wednesday = $planning['days'][2];
        $this->assertSame('2025-11-05', $wednesday['date']);
        $this->assertSame('Wednesday', $wednesday['weekday']);
        $this->assertSame(['Tools Planning Pizza'], $wednesday['meals']['dinner']['plannedDishes']);
        $this->assertSame(['Tools Planning Pizza'], $wednesday['meals']['dinner']['eaten']['dishes']);
        $this->assertSame([], $wednesday['meals']['lunch']['plannedDishes']);
        $this->assertNull($wednesday['meals']['lunch']['eaten']);
    }

    public function testPlanUnplanAndMarkAsEaten(): void
    {
        $tools = $this->getPlanningTools();

        $planned = $tools->planDishes('2025-11-12', 'lunch', ['Tools Steak', ' tools steak ', 'Tools Frites']);
        $this->assertSame(['Tools Steak', 'Tools Frites'], $planned['plannedDishes']);

        $tools->unplanDish('2025-11-12', 'lunch', 'TOOLS FRITES');

        $eaten = $tools->markPlannedMealAsEaten('2025-11-12', 'lunch');
        $this->assertSame('2025-11-12', $eaten['date']);
        $this->assertSame('lunch', $eaten['mealTime']);
        $this->assertSame(['Tools Steak'], $eaten['dishes']);
    }

    public function testUnplanUnknownDishFails(): void
    {
        $this->expectException(ToolCallException::class);
        $this->expectExceptionMessage('is not planned');

        $this->getPlanningTools()
            ->unplanDish('2025-11-13', 'dinner', 'Tools Inexistant');
    }

    public function testInvalidMealTimeFails(): void
    {
        $this->expectException(ToolCallException::class);
        $this->expectExceptionMessage('breakfast, lunch, dinner');

        $this->getPlanningTools()
            ->planDishes('2025-11-14', 'brunch', ['Tools Pancakes']);
    }

    public function testLogEatenMealMergesIntoTheSameSlot(): void
    {
        $tools = $this->getJournalTools();

        $tools->logEatenMeal('2025-11-20', 'dinner', ['Tools Soupe'], 'Chez les voisins');
        $merged = $tools->logEatenMeal('2025-11-20', 'dinner', ['Tools Fromage']);

        $this->assertSame(['Tools Fromage', 'Tools Soupe'], $merged['dishes']);
        $this->assertSame('Chez les voisins', $merged['notes']);

        $listed = $tools->listEatenMeals('2025-11-20', '2025-11-20');
        $this->assertCount(1, $listed['meals']);
        $this->assertSame($merged['id'], $listed['meals'][0]['id']);
    }

    private function getDishTools(): DishTools
    {
        return static::getContainer()->get(DishTools::class);
    }

    private function getPlanningTools(): PlanningTools
    {
        return static::getContainer()->get(PlanningTools::class);
    }

    private function getJournalTools(): JournalTools
    {
        return static::getContainer()->get(JournalTools::class);
    }
}
