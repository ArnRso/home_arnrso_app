<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Dish;
use App\Entity\PlannedMealItem;
use App\Enum\DishCategory;
use App\Enum\MealTime;
use App\Repository\EatenMealRepository;
use App\Repository\PlannedMealItemRepository;
use App\Tests\Traits\MealTestTrait;
use App\Tests\Traits\UserTestTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class MealPlanningControllerTest extends WebTestCase
{
    use UserTestTrait;
    use MealTestTrait;

    public function testPlanningRequiresAuthentication(): void
    {
        $client = static::createClient();
        $client->request('GET', '/meals/planning');

        $this->assertResponseRedirects('/login');
    }

    public function testPlanningShowsAWeekWithThreeSlotsPerDay(): void
    {
        $client = $this->createAuthenticatedClient('planning_week@example.com');

        $crawler = $client->request('GET', '/meals/planning?week=2025-06-04');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h2', 'Menu planning');
        $this->assertSelectorTextContains('main', 'Week from 02/06/2025 to 08/06/2025');
        $this->assertCount(7, $crawler->filter('section[id^="day-"]'));
        $this->assertCount(21, $crawler->filter('[data-slot]'));
        $this->assertSelectorExists('#day-2025-06-02');
        $this->assertSelectorExists('a[href="/meals/planning?week=2025-05-26"]');
        $this->assertSelectorExists('a[href="/meals/planning?week=2025-06-09"]');
    }

    public function testAddingDishesCreatesThemAndAvoidsDuplicates(): void
    {
        $client = $this->createAuthenticatedClient('planning_add@example.com');
        $existing = $this->createTestDish('Planning Quiche');

        $this->addDishes(
            $client,
            '2025-06-10',
            MealTime::Lunch,
            ['planning quiche', 'Planning Salade verte', 'Planning  salade VERTE']
        );

        $this->assertResponseRedirects('/meals/planning?week=2025-06-09#day-2025-06-10');

        $this->addDishes($client, '2025-06-10', MealTime::Lunch, ['Planning Quiche']);

        $items = $this->getPlannedItemRepository()
            ->findBySlot(new \DateTimeImmutable('2025-06-10'), MealTime::Lunch);
        $this->assertSame(
            ['Planning Quiche', 'Planning Salade verte'],
            array_map(static fn (PlannedMealItem $item): ?string => $item->getDish()->getName(), $items)
        );
        $this->assertSame($existing->getId(), $items[0]->getDish()->getId());

        $client->request('GET', '/meals/planning?week=2025-06-09');
        $this->assertSelectorTextContains('[data-slot="2025-06-10-2"]', 'Planning Salade verte');
    }

    public function testAddingWithoutDishNameShowsAnError(): void
    {
        $client = $this->createAuthenticatedClient('planning_empty@example.com');

        $this->addDishes($client, '2025-06-17', MealTime::Dinner, [' ', '']);
        $client->followRedirect();

        $this->assertSelectorTextContains('.alert-error', 'Invalid request');
    }

    public function testDishPickerGroupsDishesAndMarksPlannedOnes(): void
    {
        $client = $this->createAuthenticatedClient('planning_picker@example.com');
        $complete = $this->createTestDish('Picker Tartiflette');
        $this->createTestDish('Picker Haricots verts', DishCategory::Vegetable);
        $this->createTestPlannedItem('2025-06-25', MealTime::Dinner, $complete);

        $crawler = $client->request('GET', '/meals/planning?week=2025-06-23');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('dialog#dish-picker form#dish-picker-form');
        $this->assertSelectorExists(
            '[data-dish-picker-group]:contains("Complete meals") input[value="Picker Tartiflette"]'
        );
        $this->assertSelectorExists(
            '[data-dish-picker-group]:contains("Vegetables") input[value="Picker Haricots verts"]'
        );

        $trigger = $crawler->filter('[data-slot="2025-06-25-3"] [data-open-dish-picker]');
        $this->assertSame('2025-06-25', $trigger->attr('data-date'));
        $this->assertSame('3', $trigger->attr('data-time'));
        $this->assertSame(['Picker Tartiflette'], json_decode((string) $trigger->attr('data-planned'), true));
        $this->assertCount(
            1,
            $crawler->filter('[data-slot="2025-06-25-2"] [data-open-dish-picker]'),
            'An empty slot offers a single add button'
        );
    }

    public function testAddingWithInvalidCsrfTokenIsRejected(): void
    {
        $client = $this->createAuthenticatedClient('planning_csrf@example.com');

        $client->request('POST', '/meals/planning/add', [
            'date' => '2025-06-18',
            'time' => MealTime::Dinner->value,
            'dish' => 'Planning Pirate',
            '_token' => 'invalid',
        ]);

        $this->assertResponseRedirects('/meals/planning');
        $this->assertSame(
            [],
            $this->getPlannedItemRepository()
                ->findBySlot(new \DateTimeImmutable('2025-06-18'), MealTime::Dinner)
        );
    }

    public function testRemovingAPlannedDish(): void
    {
        $client = $this->createAuthenticatedClient('planning_remove@example.com');
        $item = $this->createTestPlannedItem(
            '2025-06-24',
            MealTime::Breakfast,
            $this->createTestDish('Planning Croissant')
        );

        $crawler = $client->request('GET', '/meals/planning?week=2025-06-23');
        $client->submit($crawler->filter(sprintf('form[action="/meals/planning/%d/remove"]', $item->getId()))->form());

        $this->assertResponseRedirects('/meals/planning?week=2025-06-23#day-2025-06-24');
        $this->assertSame(
            [],
            $this->getPlannedItemRepository()
                ->findBySlot(new \DateTimeImmutable('2025-06-24'), MealTime::Breakfast)
        );
    }

    public function testMarkingASlotAsEatenRecordsItInTheJournal(): void
    {
        $client = $this->createAuthenticatedClient('planning_eaten@example.com');
        $this->createTestPlannedItem('2025-07-01', MealTime::Dinner, $this->createTestDish('Planning Raclette'));

        $crawler = $client->request('GET', '/meals/planning?week=2025-06-30');
        $client->submit($crawler->filter('[data-slot="2025-07-01-3"] form[action="/meals/planning/eaten"]')->form());

        $this->assertResponseRedirects('/meals/planning?week=2025-06-30#day-2025-07-01');
        $client->followRedirect();
        $this->assertSelectorTextContains('.alert-success', 'Meal recorded in the journal.');
        $this->assertSelectorExists('[data-slot="2025-07-01-3"] a.badge-success');

        $eatenMeal = $this->getEatenMealRepository()
            ->findOneBySlot(new \DateTimeImmutable('2025-07-01'), MealTime::Dinner);
        $this->assertNotNull($eatenMeal);
        $this->assertSame(
            ['Planning Raclette'],
            $eatenMeal->getDishes()
                ->map(static fn (Dish $dish): ?string => $dish->getName())
                ->getValues()
        );
    }

    public function testMealsMenuIsInNavbar(): void
    {
        $client = $this->createAuthenticatedClient('planning_nav@example.com');

        $client->request('GET', '/');

        $this->assertSelectorExists('.navbar summary:contains("Meals")');
        $this->assertSelectorExists('.navbar a[href="/meals/planning"]');
        $this->assertSelectorExists('.navbar a[href="/meals/journal"]');
        $this->assertSelectorExists('.navbar a[href="/meals/dishes"]');
    }

    private function createAuthenticatedClient(string $email): KernelBrowser
    {
        $client = static::createClient();
        $client->loginUser($this->createTestUser($email));

        return $client;
    }

    /**
     * Submits the dish picker as the JavaScript does once a slot is chosen.
     *
     * @param list<string> $dishes picked or newly typed dish names
     */
    private function addDishes(KernelBrowser $client, string $date, MealTime $time, array $dishes): void
    {
        $crawler = $client->request('GET', '/meals/planning?week=' . $date);
        $token = $crawler->filter('#dish-picker-form input[name="_token"]')
            ->attr('value');

        $client->request('POST', '/meals/planning/add', [
            'date' => $date,
            'time' => $time->value,
            'dishes' => $dishes,
            '_token' => $token,
        ]);
    }

    private function getPlannedItemRepository(): PlannedMealItemRepository
    {
        return static::getContainer()->get(PlannedMealItemRepository::class);
    }

    private function getEatenMealRepository(): EatenMealRepository
    {
        return static::getContainer()->get(EatenMealRepository::class);
    }
}
