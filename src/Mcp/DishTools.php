<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Entity\Dish;
use App\Repository\DishRepository;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class DishTools
{
    private const array KINDS = ['complete', 'component'];

    private const array CATEGORIES = ['protein', 'vegetable', 'starch', 'starter', 'dessert'];

    public function __construct(
        private readonly DishRepository $dishRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
        private readonly MealPresenter $presenter
    ) {
    }

    /**
     * @param string|null $search Case-insensitive filter on the dish name
     * @param string      $sort   "name" (alphabetical) or "last_eaten" (never eaten first, then the ones not eaten for the longest time)
     * @param string|null $kind   Only "complete" meals or only "component" dishes, all of them when omitted
     *
     * @return array{dishes: list<array<string, mixed>>}
     */
    #[McpTool(
        name: 'list_dishes',
        description: 'List the dish catalogue with how many times each dish was eaten and when it was last eaten. Useful to find meal ideas. A dish is either a complete meal on its own, or a component (protein, vegetable, starch, starter, dessert) to combine with others.',
        annotations: new ToolAnnotations(readOnlyHint: true)
    )]
    public function listDishes(
        ?string $search = null,
        #[Schema(enum: [DishRepository::SORT_NAME, DishRepository::SORT_LAST_EATEN])]
        string $sort = DishRepository::SORT_NAME,
        #[Schema(enum: self::KINDS)]
        ?string $kind = null
    ): array {
        $sort = $sort === DishRepository::SORT_LAST_EATEN ? DishRepository::SORT_LAST_EATEN : DishRepository::SORT_NAME;
        $search = mb_strtolower(trim($search ?? ''));

        $dishes = [];
        foreach ($this->dishRepository->findAllWithStats(
            $sort,
            $kind === null ? null : ToolArguments::dishKind($kind)
        ) as $row) {
            if ($search !== '' && ! str_contains(mb_strtolower((string) $row['dish']->getName()), $search)) {
                continue;
            }

            $dishes[] = [
                ...$this->presenter->dish($row['dish']),
                'eatenCount' => $row['eatenCount'],
                'lastEatenOn' => $row['lastEatenOn'],
            ];
        }

        return [
            'dishes' => $dishes,
        ];
    }

    /**
     * @param string      $name     Name of the dish, must be unique
     * @param string      $kind     "complete" for a meal on its own, "component" for a part of a meal
     * @param string|null $category Required for a component, ignored for a complete meal
     * @param string|null $notes    Free notes (recipe idea, where it comes from…)
     *
     * @return array<string, mixed>
     */
    #[McpTool(
        name: 'create_dish',
        description: 'Add a dish to the catalogue, either a complete meal or a component of a meal.'
    )]
    public function createDish(
        string $name,
        #[Schema(enum: self::KINDS)]
        string $kind = 'complete',
        #[Schema(enum: self::CATEGORIES)]
        ?string $category = null,
        ?string $notes = null
    ): array {
        $dish = new Dish();
        $dish->setName(trim($name));
        $dish->setKind(ToolArguments::dishKind($kind));
        $dish->setCategory($category === null ? null : ToolArguments::dishCategory($category));
        $dish->setNotes($notes);

        $this->validate($dish);
        $this->entityManager->persist($dish);
        $this->entityManager->flush();

        return $this->presenter->dish($dish);
    }

    /**
     * @param int         $id       Id of the dish, as returned by list_dishes
     * @param string|null $name     New name, left unchanged when omitted
     * @param string|null $kind     New kind, left unchanged when omitted; turning a dish into a component requires a category
     * @param string|null $category New category of a component, left unchanged when omitted
     * @param string|null $notes    New notes, left unchanged when omitted; an empty string clears them
     *
     * @return array<string, mixed>
     */
    #[McpTool(
        name: 'update_dish',
        description: 'Rename a dish or change its kind, category or notes.',
        annotations: new ToolAnnotations(idempotentHint: true)
    )]
    public function updateDish(
        int $id,
        ?string $name = null,
        #[Schema(enum: self::KINDS)]
        ?string $kind = null,
        #[Schema(enum: self::CATEGORIES)]
        ?string $category = null,
        ?string $notes = null
    ): array {
        $dish = $this->dishRepository->find($id) ?? throw new ToolCallException(sprintf('No dish with id %d.', $id));

        if ($name !== null) {
            $dish->setName(trim($name));
        }

        if ($kind !== null) {
            $dish->setKind(ToolArguments::dishKind($kind));
        }

        if ($category !== null) {
            $dish->setCategory(ToolArguments::dishCategory($category));
        }

        if ($notes !== null) {
            $dish->setNotes($notes === '' ? null : $notes);
        }

        $this->validate($dish);
        $this->entityManager->flush();

        return $this->presenter->dish($dish);
    }

    private function validate(Dish $dish): void
    {
        $violations = $this->validator->validate($dish);

        if ($violations->count() > 0) {
            $messages = [];
            foreach ($violations as $violation) {
                $messages[] = sprintf('%s: %s', $violation->getPropertyPath(), $violation->getMessage());
            }

            throw new ToolCallException(implode(' ', $messages));
        }
    }
}
