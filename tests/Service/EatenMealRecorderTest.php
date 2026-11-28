<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Dish;
use App\Enum\MealTime;
use App\Service\EatenMealRecorder;
use App\Tests\Traits\MealTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class EatenMealRecorderTest extends KernelTestCase
{
    use MealTestTrait;

    public function testRecordsPlannedDishesInJournal(): void
    {
        $soup = $this->createTestDish('Recorder Soupe');
        $bread = $this->createTestDish('Recorder Pain');
        $this->createTestPlannedItem('2025-03-03', MealTime::Dinner, $soup);
        $this->createTestPlannedItem('2025-03-03', MealTime::Dinner, $bread);
        $this->createTestPlannedItem('2025-03-03', MealTime::Lunch, $this->createTestDish('Recorder Autre'));

        $eatenMeal = $this->getRecorder()
            ->recordPlannedSlot(new \DateTimeImmutable('2025-03-03'), MealTime::Dinner);

        $this->assertNotNull($eatenMeal);
        $this->assertNotNull($eatenMeal->getId());
        $this->assertSame(MealTime::Dinner, $eatenMeal->getTime());
        $this->assertSame(
            ['Recorder Pain', 'Recorder Soupe'],
            $this->getDishNames($eatenMeal->getDishes()->toArray())
        );
    }

    public function testMergesIntoExistingJournalEntry(): void
    {
        $existingDish = $this->createTestDish('Recorder Déjà mangé');
        $plannedDish = $this->createTestDish('Recorder Prévu');
        $existing = $this->createTestEatenMeal('2025-03-04', MealTime::Lunch, $existingDish);
        $this->createTestPlannedItem('2025-03-04', MealTime::Lunch, $plannedDish);

        $eatenMeal = $this->getRecorder()
            ->recordPlannedSlot(new \DateTimeImmutable('2025-03-04'), MealTime::Lunch);

        $this->assertSame($existing->getId(), $eatenMeal?->getId());
        $this->assertCount(2, $existing->getDishes());
    }

    public function testReturnsNullWhenNothingIsPlanned(): void
    {
        $this->assertNull(
            $this->getRecorder()
                ->recordPlannedSlot(new \DateTimeImmutable('2025-03-05'), MealTime::Breakfast)
        );
    }

    private function getRecorder(): EatenMealRecorder
    {
        return static::getContainer()->get(EatenMealRecorder::class);
    }

    /**
     * @param array<Dish> $dishes
     *
     * @return list<string|null>
     */
    private function getDishNames(array $dishes): array
    {
        $names = array_values(array_map(static fn (Dish $dish): ?string => $dish->getName(), $dishes));
        sort($names);

        return $names;
    }
}
