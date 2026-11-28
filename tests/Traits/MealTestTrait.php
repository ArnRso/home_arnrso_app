<?php

declare(strict_types=1);

namespace App\Tests\Traits;

use App\Entity\Dish;
use App\Entity\EatenMeal;
use App\Entity\PlannedMealItem;
use App\Enum\MealTime;
use Doctrine\ORM\EntityManagerInterface;

trait MealTestTrait
{
    private function createTestDish(string $name): Dish
    {
        $dish = new Dish();
        $dish->setName($name);

        $entityManager = $this->getEntityManager();
        $entityManager->persist($dish);
        $entityManager->flush();

        return $dish;
    }

    private function createTestPlannedItem(string $date, MealTime $time, Dish $dish): PlannedMealItem
    {
        $item = new PlannedMealItem(new \DateTimeImmutable($date), $time, $dish);

        $entityManager = $this->getEntityManager();
        $entityManager->persist($item);
        $entityManager->flush();

        return $item;
    }

    private function createTestEatenMeal(string $date, MealTime $time, Dish ...$dishes): EatenMeal
    {
        $eatenMeal = new EatenMeal();
        $eatenMeal->setDate(new \DateTimeImmutable($date));
        $eatenMeal->setTime($time);
        foreach ($dishes as $dish) {
            $eatenMeal->addDish($dish);
        }

        $entityManager = $this->getEntityManager();
        $entityManager->persist($eatenMeal);
        $entityManager->flush();

        return $eatenMeal;
    }

    private function getEntityManager(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }
}
