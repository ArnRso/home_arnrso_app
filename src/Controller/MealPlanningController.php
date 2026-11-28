<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Dish;
use App\Entity\EatenMeal;
use App\Entity\PlannedMealItem;
use App\Enum\DishCategory;
use App\Enum\DishKind;
use App\Enum\MealTime;
use App\Model\Week;
use App\Repository\DishRepository;
use App\Service\DishResolver;
use App\Service\EatenMealRecorder;
use App\Service\MealPlanner;
use App\Service\WeekPlanningBuilder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/meals/planning', name: 'app_meal_planning_')]
class MealPlanningController extends AbstractController
{
    private const string CSRF_TOKEN_ID = 'meal_planning';

    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly ClockInterface $clock
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(
        WeekPlanningBuilder $weekPlanningBuilder,
        DishRepository $dishRepository,
        #[MapQueryParameter]
        ?string $week = null
    ): Response {
        $today = $this->clock->now()
            ->setTime(0, 0);
        $currentWeek = Week::fromDateString($week, $today);

        return $this->render('meal/planning.html.twig', [
            'week' => $currentWeek,
            'today' => $today,
            'slots' => $weekPlanningBuilder->build($currentWeek),
            'mealTimes' => MealTime::cases(),
            'dishGroups' => $this->groupDishes($dishRepository->findAllOrderedByName()),
            'csrfTokenId' => self::CSRF_TOKEN_ID,
        ]);
    }

    /**
     * Picked dishes come as "dishes[]", while "dish" holds the free text typed to create new ones.
     */
    #[Route('/add', name: 'add', methods: ['POST'])]
    public function add(Request $request, DishResolver $dishResolver, MealPlanner $mealPlanner): Response
    {
        $slot = $this->getSlotFromRequest($request);
        $pickedNames = array_filter($request->request->all('dishes'), is_string(...));
        $names = $dishResolver->uniqueNames([
            ...$pickedNames,
            ...$dishResolver->splitNames($request->request->getString('dish')),
        ]);

        if ($slot === null || $names === []) {
            $this->addFlash('error', $this->translator->trans('planning.flash.invalid'));

            return $this->redirectToWeek($slot['date'] ?? null);
        }

        $mealPlanner->plan($slot['date'], $slot['time'], $names);

        return $this->redirectToWeek($slot['date']);
    }

    #[Route('/{id}/remove', name: 'remove', methods: ['POST'])]
    public function remove(PlannedMealItem $item, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (! $this->isCsrfTokenValid(self::CSRF_TOKEN_ID, $request->request->getString('_token'))) {
            $this->addFlash('error', $this->translator->trans('error.invalid_csrf'));

            return $this->redirectToWeek($item->getDate());
        }

        $entityManager->remove($item);
        $entityManager->flush();

        return $this->redirectToWeek($item->getDate());
    }

    #[Route('/eaten', name: 'eaten', methods: ['POST'])]
    public function eaten(Request $request, EatenMealRecorder $eatenMealRecorder): Response
    {
        $slot = $this->getSlotFromRequest($request);

        if ($slot === null || ! $eatenMealRecorder->recordPlannedSlot(
            $slot['date'],
            $slot['time']
        ) instanceof EatenMeal) {
            $this->addFlash('error', $this->translator->trans('planning.flash.invalid'));

            return $this->redirectToWeek($slot['date'] ?? null);
        }

        $this->addFlash('success', $this->translator->trans('planning.flash.recorded'));

        return $this->redirectToWeek($slot['date']);
    }

    /**
     * @return array{date: \DateTimeImmutable, time: MealTime}|null
     */
    private function getSlotFromRequest(Request $request): ?array
    {
        if (! $this->isCsrfTokenValid(self::CSRF_TOKEN_ID, $request->request->getString('_token'))) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $request->request->getString('date'));
        $time = MealTime::tryFrom($request->request->getInt('time'));

        if ($date === false || $time === null) {
            return null;
        }

        return [
            'date' => $date,
            'time' => $time,
        ];
    }

    private function redirectToWeek(?\DateTimeImmutable $date): Response
    {
        if ($date === null) {
            return $this->redirectToRoute('app_meal_planning_index');
        }

        return $this->redirectToRoute('app_meal_planning_index', [
            'week' => Week::containing($date)->start->format('Y-m-d'),
            '_fragment' => 'day-' . $date->format('Y-m-d'),
        ]);
    }

    /**
     * Complete meals first, then the components by category, so that a meal can be composed group after group.
     *
     * @param list<Dish> $dishes ordered by name
     *
     * @return list<array{label: string, dishes: list<Dish>}> without empty groups
     */
    private function groupDishes(array $dishes): array
    {
        $groups = [
            DishKind::Complete->value => [
                'label' => DishKind::Complete->getTranslationKey() . '_plural',
                'dishes' => [],
            ],
        ];
        foreach (DishCategory::cases() as $category) {
            $groups[$category->value] = [
                'label' => $category->getTranslationKey(),
                'dishes' => [],
            ];
        }

        foreach ($dishes as $dish) {
            $category = $dish->getCategory();
            $groupKey = $category instanceof DishCategory ? $category->value : DishKind::Complete->value;
            $groups[$groupKey]['dishes'][] = $dish;
        }

        return array_values(array_filter($groups, static fn (array $group): bool => $group['dishes'] !== []));
    }
}
