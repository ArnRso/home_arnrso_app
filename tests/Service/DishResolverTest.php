<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Enum\DishKind;
use App\Service\DishResolver;
use App\Tests\Traits\MealTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class DishResolverTest extends KernelTestCase
{
    use MealTestTrait;

    public function testResolveReturnsExistingDishIgnoringCase(): void
    {
        $existing = $this->createTestDish('Resolver Lasagnes');

        $resolved = $this->getResolver()
            ->resolve('  resolver   LASAGNES ');

        $this->assertSame($existing->getId(), $resolved->getId());
    }

    public function testResolveCreatesMissingDish(): void
    {
        $dish = $this->getResolver()
            ->resolve('  Resolver   Gratin dauphinois ');

        $this->assertNull($dish->getId());
        $this->assertSame('Resolver Gratin dauphinois', $dish->getName());
        $this->assertSame(DishKind::Complete, $dish->getKind());
        $this->assertNull($dish->getCategory());
        $this->assertTrue($this->getEntityManager()->contains($dish));
    }

    public function testSplitNamesTrimsAndRemovesDuplicates(): void
    {
        $this->assertSame(
            ['Riz', 'Poulet curry', 'Salade'],
            $this->getResolver()
                ->splitNames(' Riz, Poulet  curry ,, riz , Salade ,')
        );
    }

    private function getResolver(): DishResolver
    {
        return static::getContainer()->get(DishResolver::class);
    }
}
