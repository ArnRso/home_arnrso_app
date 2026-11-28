<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Dish;
use App\Enum\MealTime;
use App\Repository\DishRepository;
use App\Repository\EatenMealRepository;
use App\Tests\Traits\MealTestTrait;
use App\Tests\Traits\UserTestTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class JournalControllerTest extends WebTestCase
{
    use UserTestTrait;
    use MealTestTrait;

    public function testJournalRequiresAuthentication(): void
    {
        $client = static::createClient();
        $client->request('GET', '/meals/journal');

        $this->assertResponseRedirects('/login');
    }

    public function testLoggingAMealWithExistingAndNewDishes(): void
    {
        $client = $this->createAuthenticatedClient('journal_new@example.com');
        $existing = $this->createTestDish('Journal Pâtes');

        $crawler = $client->request('GET', '/meals/journal/new?date=2025-08-04&time=2');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[name="eaten_meal[date]"][value="2025-08-04"]');
        $this->assertSelectorExists('input[name="eaten_meal[time]"][value="2"][checked]');

        $form = $crawler->selectButton('Save')
            ->form();
        $values = $form->getPhpValues();
        $values['eaten_meal']['dishes'] = [(string) $existing->getId()];
        $values['eaten_meal']['newDishes'] = 'Journal Pesto, journal pâtes';
        $values['eaten_meal']['notes'] = 'Chez mamie';
        $client->request('POST', $form->getUri(), $values);

        $this->assertResponseRedirects('/meals/journal');
        $client->followRedirect();
        $this->assertSelectorTextContains('.alert-success', 'Meal recorded.');
        $this->assertSelectorExists('.journal-entry:contains("Journal Pesto"):contains("Chez mamie")');

        $eatenMeal = $this->getEatenMealRepository()
            ->findOneBySlot(new \DateTimeImmutable('2025-08-04'), MealTime::Lunch);
        $this->assertNotNull($eatenMeal);
        $this->assertCount(2, $eatenMeal->getDishes());
        $this->assertInstanceOf(Dish::class, static::getContainer()->get(DishRepository::class)->findOneBy([
            'name' => 'Journal Pesto',
        ]));
    }

    public function testLoggingAMealRequiresAtLeastOneDish(): void
    {
        $client = $this->createAuthenticatedClient('journal_empty@example.com');

        $crawler = $client->request('GET', '/meals/journal/new?date=2025-08-05&time=3');
        $client->submit($crawler->selectButton('Save')->form());

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('.text-error', 'Pick or type at least one dish.');
    }

    public function testLoggingTheSameSlotTwiceIsRejected(): void
    {
        $client = $this->createAuthenticatedClient('journal_twice@example.com');
        $this->createTestEatenMeal('2025-08-06', MealTime::Dinner, $this->createTestDish('Journal Pizza'));

        $crawler = $client->request('GET', '/meals/journal/new?date=2025-08-06&time=3');
        $client->submit($crawler->selectButton('Save')->form(), [
            'eaten_meal[newDishes]' => 'Journal Burger',
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('.text-error', 'A meal is already recorded for this day and time.');
    }

    public function testEditingAndDeletingAMeal(): void
    {
        $client = $this->createAuthenticatedClient('journal_edit@example.com');
        $eatenMeal = $this->createTestEatenMeal(
            '2025-08-07',
            MealTime::Lunch,
            $this->createTestDish('Journal Couscous')
        );
        $id = $eatenMeal->getId();

        $crawler = $client->request('GET', sprintf('/meals/journal/%d/edit', $id));
        $client->submit($crawler->selectButton('Save')->form(), [
            'eaten_meal[notes]' => 'Excellent',
        ]);
        $this->assertResponseRedirects('/meals/journal');

        $crawler = $client->followRedirect();
        $this->assertSelectorTextContains('.alert-success', 'Meal updated.');

        $client->submit($crawler->filter(sprintf('form[action="/meals/journal/%d/delete"]', $id))->form());
        $this->assertResponseRedirects('/meals/journal');
        $client->followRedirect();
        $this->assertSelectorTextContains('.alert-success', 'Meal deleted.');
        $this->assertNull($this->getEatenMealRepository()->find($id));
    }

    private function createAuthenticatedClient(string $email): KernelBrowser
    {
        $client = static::createClient();
        $client->loginUser($this->createTestUser($email));

        return $client;
    }

    private function getEatenMealRepository(): EatenMealRepository
    {
        return static::getContainer()->get(EatenMealRepository::class);
    }
}
