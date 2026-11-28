<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\EatenMeal;
use App\Enum\MealTime;
use App\Form\EatenMealType;
use App\Repository\EatenMealRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/meals/journal', name: 'app_meal_journal_')]
class JournalController extends AbstractController
{
    private const int PER_PAGE = 30;

    public function __construct(
        private readonly TranslatorInterface $translator
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EatenMealRepository $eatenMealRepository, #[MapQueryParameter] int $page = 1): Response
    {
        $page = max(1, $page);
        $eatenMeals = $eatenMealRepository->findLatest(($page - 1) * self::PER_PAGE, self::PER_PAGE + 1);

        return $this->render('meal/journal/index.html.twig', [
            'eatenMeals' => array_slice($eatenMeals, 0, self::PER_PAGE),
            'page' => $page,
            'hasNextPage' => count($eatenMeals) > self::PER_PAGE,
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        ClockInterface $clock,
        #[MapQueryParameter]
        ?string $date = null,
        #[MapQueryParameter]
        ?int $time = null
    ): Response {
        $parsedDate = $date === null ? false : \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        $eatenMeal = new EatenMeal();
        $eatenMeal->setDate($parsedDate === false ? $clock->now()->setTime(0, 0) : $parsedDate);
        $eatenMeal->setTime($time === null ? null : MealTime::tryFrom($time));

        $form = $this->createForm(EatenMealType::class, $eatenMeal);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($eatenMeal);
            $entityManager->flush();

            $this->addFlash('success', $this->translator->trans('journal.flash.created'));

            return $this->redirectToRoute('app_meal_journal_index');
        }

        return $this->render('meal/journal/form.html.twig', [
            'form' => $form,
            'eatenMeal' => $eatenMeal,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(EatenMeal $eatenMeal, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(EatenMealType::class, $eatenMeal);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', $this->translator->trans('journal.flash.updated'));

            return $this->redirectToRoute('app_meal_journal_index');
        }

        return $this->render('meal/journal/form.html.twig', [
            'form' => $form,
            'eatenMeal' => $eatenMeal,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(EatenMeal $eatenMeal, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (! $this->isCsrfTokenValid(
            'delete_eaten_meal_' . $eatenMeal->getId(),
            $request->request->getString('_token')
        )) {
            $this->addFlash('error', $this->translator->trans('error.invalid_csrf'));

            return $this->redirectToRoute('app_meal_journal_index');
        }

        $entityManager->remove($eatenMeal);
        $entityManager->flush();

        $this->addFlash('success', $this->translator->trans('journal.flash.deleted'));

        return $this->redirectToRoute('app_meal_journal_index');
    }
}
