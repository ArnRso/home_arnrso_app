<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Dish;
use App\Enum\DishKind;
use App\Form\DishType;
use App\Repository\DishRepository;
use App\Repository\PlannedMealItemRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/meals/dishes', name: 'app_dish_')]
class DishController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(
        DishRepository $dishRepository,
        #[MapQueryParameter]
        ?string $sort = null,
        #[MapQueryParameter]
        ?string $kind = null
    ): Response {
        $sort = $sort === DishRepository::SORT_LAST_EATEN ? DishRepository::SORT_LAST_EATEN : DishRepository::SORT_NAME;
        $dishKind = $kind === null ? null : DishKind::tryFrom($kind);

        return $this->render('meal/dish/index.html.twig', [
            'rows' => $dishRepository->findAllWithStats($sort, $dishKind),
            'sort' => $sort,
            'kind' => $dishKind,
            'kinds' => DishKind::cases(),
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $dish = new Dish();
        $form = $this->createForm(DishType::class, $dish);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($dish);
            $entityManager->flush();

            $this->addFlash('success', $this->translator->trans('dish.flash.created'));

            return $this->redirectToRoute('app_dish_index');
        }

        return $this->render('meal/dish/form.html.twig', [
            'form' => $form,
            'dish' => $dish,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(Dish $dish, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(DishType::class, $dish);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', $this->translator->trans('dish.flash.updated'));

            return $this->redirectToRoute('app_dish_index');
        }

        return $this->render('meal/dish/form.html.twig', [
            'form' => $form,
            'dish' => $dish,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(
        Dish $dish,
        Request $request,
        EntityManagerInterface $entityManager,
        PlannedMealItemRepository $plannedMealItemRepository
    ): Response {
        if (! $this->isCsrfTokenValid('delete_dish_' . $dish->getId(), $request->request->getString('_token'))) {
            $this->addFlash('error', $this->translator->trans('error.invalid_csrf'));

            return $this->redirectToRoute('app_dish_index');
        }

        // Keeps the journal intact: a dish that has been eaten stays in the history.
        if (! $dish->getEatenMeals()->isEmpty()) {
            $this->addFlash('error', $this->translator->trans('dish.flash.used_in_journal'));

            return $this->redirectToRoute('app_dish_index');
        }

        $plannedMealItemRepository->deleteByDish($dish);
        $entityManager->remove($dish);
        $entityManager->flush();

        $this->addFlash('success', $this->translator->trans('dish.flash.deleted'));

        return $this->redirectToRoute('app_dish_index');
    }
}
