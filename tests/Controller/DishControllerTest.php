<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Dish;
use App\Enum\DishCategory;
use App\Enum\DishKind;
use App\Enum\MealTime;
use App\Repository\DishRepository;
use App\Repository\PlannedMealItemRepository;
use App\Tests\Traits\MealTestTrait;
use App\Tests\Traits\UserTestTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class DishControllerTest extends WebTestCase
{
    use UserTestTrait;
    use MealTestTrait;

    public function testDishesRequireAuthentication(): void
    {
        $client = static::createClient();
        $client->request('GET', '/meals/dishes');

        $this->assertResponseRedirects('/login');
    }

    public function testCreatingAMealComponent(): void
    {
        $client = $this->createAuthenticatedClient('dish_new@example.com');

        $crawler = $client->request('GET', '/meals/dishes/new');
        $client->submit($crawler->selectButton('Save')->form(), [
            'dish[name]' => 'Dish Tiramisu',
            'dish[kind]' => DishKind::Component->value,
            'dish[category]' => DishCategory::Dessert->value,
            'dish[notes]' => 'Recette de famille',
        ]);

        $this->assertResponseRedirects('/meals/dishes');
        $client->followRedirect();
        $this->assertSelectorTextContains('.alert-success', 'Dish created.');
        $this->assertSelectorExists('.dish-row:contains("Dish Tiramisu"):contains("Dessert"):contains("Never")');
    }

    public function testACompleteMealHasNoCategory(): void
    {
        $client = $this->createAuthenticatedClient('dish_complete@example.com');

        $crawler = $client->request('GET', '/meals/dishes/new');
        $client->submit($crawler->selectButton('Save')->form(), [
            'dish[name]' => 'Dish Couscous',
            'dish[kind]' => DishKind::Complete->value,
            'dish[category]' => DishCategory::Protein->value,
        ]);

        $this->assertResponseRedirects('/meals/dishes');
        $dish = static::getContainer()->get(DishRepository::class)->findOneBy([
            'name' => 'Dish Couscous',
        ]);
        $this->assertInstanceOf(Dish::class, $dish);
        $this->assertSame(DishKind::Complete, $dish->getKind());
        $this->assertNull($dish->getCategory());
    }

    public function testAMealComponentRequiresACategory(): void
    {
        $client = $this->createAuthenticatedClient('dish_component@example.com');

        $crawler = $client->request('GET', '/meals/dishes/new');
        $client->submit($crawler->selectButton('Save')->form(), [
            'dish[name]' => 'Dish Steak',
            'dish[kind]' => DishKind::Component->value,
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('.text-error', 'Pick a category for a meal component.');
    }

    public function testIndexFiltersByKind(): void
    {
        $client = $this->createAuthenticatedClient('dish_filter@example.com');
        $this->createTestDish('Dish Filtre Gratin');
        $this->createTestDish('Dish Filtre Carottes', DishCategory::Vegetable);

        $client->request('GET', '/meals/dishes?kind=component');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('.dish-row:contains("Dish Filtre Carottes"):contains("Vegetables")');
        $this->assertSelectorNotExists('.dish-row:contains("Dish Filtre Gratin")');
        $this->assertSelectorExists('a.btn-active[href="/meals/dishes?kind=component"]');
    }

    public function testDishNameMustBeUnique(): void
    {
        $client = $this->createAuthenticatedClient('dish_unique@example.com');
        $this->createTestDish('Dish Unique');

        $crawler = $client->request('GET', '/meals/dishes/new');
        $client->submit($crawler->selectButton('Save')->form(), [
            'dish[name]' => 'Dish Unique',
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('.text-error', 'A dish with this name already exists.');
    }

    public function testIndexShowsStatsAndSortsByLastEaten(): void
    {
        $client = $this->createAuthenticatedClient('dish_stats@example.com');
        $recent = $this->createTestDish('Dish Stats Récent');
        $old = $this->createTestDish('Dish Stats Ancien');
        $this->createTestEatenMeal('2024-01-10', MealTime::Lunch, $old);
        $this->createTestEatenMeal('2024-01-11', MealTime::Lunch, $old, $recent);
        $this->createTestEatenMeal('2024-02-20', MealTime::Dinner, $recent);

        $crawler = $client->request('GET', '/meals/dishes?sort=last_eaten');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('.dish-row:contains("Dish Stats Ancien"):contains("11/01/2024")');
        $this->assertSelectorExists('.dish-row:contains("Dish Stats Récent"):contains("20/02/2024")');

        $names = $crawler->filter('.dish-row .font-medium')
            ->each(static fn ($node): string => $node->text());
        $this->assertLessThan(
            array_search('Dish Stats Récent', $names, true),
            array_search('Dish Stats Ancien', $names, true)
        );
    }

    public function testDeletingAnUnusedDishAlsoRemovesItFromThePlanning(): void
    {
        $client = $this->createAuthenticatedClient('dish_delete@example.com');
        $dish = $this->createTestDish('Dish À supprimer');
        $id = $dish->getId();
        $this->createTestPlannedItem('2025-09-01', MealTime::Lunch, $dish);

        $crawler = $client->request('GET', '/meals/dishes');
        $client->submit($crawler->filter(sprintf('form[action="/meals/dishes/%d/delete"]', $id))->form());

        $this->assertResponseRedirects('/meals/dishes');
        $this->assertNull(static::getContainer()->get(DishRepository::class)->find($id));
        $this->assertSame(
            [],
            static::getContainer()->get(PlannedMealItemRepository::class)->findBySlot(new \DateTimeImmutable(
                '2025-09-01'
            ), MealTime::Lunch)
        );
    }

    public function testADishFromTheJournalCannotBeDeleted(): void
    {
        $client = $this->createAuthenticatedClient('dish_used@example.com');
        $dish = $this->createTestDish('Dish Utilisé');
        $this->createTestEatenMeal('2025-09-02', MealTime::Dinner, $dish);

        $crawler = $client->request('GET', '/meals/dishes');
        $deleteForm = sprintf('form[action="/meals/dishes/%d/delete"]', $dish->getId());
        $this->assertSelectorExists($deleteForm . ' button[disabled]');

        $client->submit($crawler->filter($deleteForm)->form());

        $this->assertResponseRedirects('/meals/dishes');
        $client->followRedirect();
        $this->assertSelectorTextContains('.alert-error', 'This dish appears in the meal journal');
        $this->assertNotNull(static::getContainer()->get(DishRepository::class)->find($dish->getId()));
    }

    private function createAuthenticatedClient(string $email): KernelBrowser
    {
        $client = static::createClient();
        $client->loginUser($this->createTestUser($email));

        return $client;
    }
}
