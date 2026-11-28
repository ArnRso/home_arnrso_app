<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\EatenMeal;
use App\Entity\PlannedMealItem;
use App\Enum\MealTime;
use App\Model\Week;
use App\Repository\DishRepository;
use App\Repository\EatenMealRepository;
use App\Repository\PlannedMealItemRepository;
use App\Service\DishResolver;
use App\Service\EatenMealRecorder;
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
        PlannedMealItemRepository $plannedMealItemRepository,
        EatenMealRepository $eatenMealRepository,
        DishRepository $dishRepository,
        #[MapQueryParameter]
        ?string $week = null
    ): Response {
        $today = $this->clock->now()
            ->setTime(0, 0);
        $currentWeek = Week::fromDateString($week, $today);

        /** @var array<string, array<int, array{items: list<PlannedMealItem>, eaten: EatenMeal|null}>> $slots */
        $slots = [];
        foreach ($currentWeek->days() as $day) {
            foreach (MealTime::cases() as $time) {
                $slots[$day->format('Y-m-d')][$time->value] = [
                    'items' => [],
                    'eaten' => null,
                ];
            }
        }

        foreach ($plannedMealItemRepository->findBetween($currentWeek->start, $currentWeek->end()) as $item) {
            $slots[$item->getDate()->format('Y-m-d')][$item->getTime()->value]['items'][] = $item;
        }

        foreach ($eatenMealRepository->findBetween($currentWeek->start, $currentWeek->end()) as $eatenMeal) {
            $date = $eatenMeal->getDate();
            $time = $eatenMeal->getTime();
            if ($date !== null && $time !== null) {
                $slots[$date->format('Y-m-d')][$time->value]['eaten'] = $eatenMeal;
            }
        }

        return $this->render('meal/planning.html.twig', [
            'week' => $currentWeek,
            'today' => $today,
            'slots' => $slots,
            'mealTimes' => MealTime::cases(),
            'dishes' => $dishRepository->findAllOrderedByName(),
            'csrfTokenId' => self::CSRF_TOKEN_ID,
        ]);
    }

    #[Route('/add', name: 'add', methods: ['POST'])]
    public function add(
        Request $request,
        PlannedMealItemRepository $plannedMealItemRepository,
        DishResolver $dishResolver,
        EntityManagerInterface $entityManager
    ): Response {
        $slot = $this->getSlotFromRequest($request);
        $names = $dishResolver->splitNames($request->request->getString('dish'));

        if ($slot === null || $names === []) {
            $this->addFlash('error', $this->translator->trans('planning.flash.invalid'));

            return $this->redirectToWeek($slot['date'] ?? null);
        }

        foreach ($names as $name) {
            $dish = $dishResolver->resolve($name);

            $alreadyPlanned = $dish->getId() !== null && $plannedMealItemRepository->findOneBy([
                'date' => $slot['date'],
                'time' => $slot['time'],
                'dish' => $dish,
            ]) !== null;

            if (! $alreadyPlanned) {
                $entityManager->persist(new PlannedMealItem($slot['date'], $slot['time'], $dish));
            }
        }

        $entityManager->flush();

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
}
