<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Dish;
use App\Repository\DishRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Finds a dish by its name, or creates it on the fly so that dishes can be typed freely while planning.
 */
class DishResolver
{
    public function __construct(
        private readonly DishRepository $dishRepository,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    /**
     * The new dish is persisted but not flushed.
     */
    public function resolve(string $name): Dish
    {
        $name = $this->normalize($name);

        $dish = $this->dishRepository->findOneByNameInsensitive($name);
        if ($dish instanceof Dish) {
            return $dish;
        }

        $dish = new Dish();
        $dish->setName($name);
        $this->entityManager->persist($dish);

        return $dish;
    }

    /**
     * @return list<string>
     */
    public function splitNames(string $names): array
    {
        $unique = [];
        foreach (explode(',', $names) as $name) {
            $name = $this->normalize($name);
            if ($name !== '') {
                $unique[mb_strtolower($name)] ??= $name;
            }
        }

        return array_values($unique);
    }

    private function normalize(string $name): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $name));
    }
}
