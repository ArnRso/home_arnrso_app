<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Dish;
use App\Entity\EatenMeal;
use App\Enum\MealTime;
use App\Service\DishResolver;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<EatenMeal>
 */
class EatenMealType extends AbstractType
{
    public function __construct(
        private readonly DishResolver $dishResolver
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('date', DateType::class, [
                'label' => 'journal.form.date',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('time', EnumType::class, [
                'class' => MealTime::class,
                'label' => 'journal.form.time',
                'expanded' => true,
                'choice_label' => static fn (MealTime $time): string => $time->getTranslationKey(),
                'attr' => [
                    'class' => 'flex flex-wrap gap-4',
                ],
            ])
            ->add('dishes', EntityType::class, [
                'class' => Dish::class,
                'label' => 'journal.form.dishes',
                'choice_label' => 'name',
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'query_builder' => static fn (EntityRepository $repository): QueryBuilder => $repository->createQueryBuilder(
                    'd'
                )
                    ->orderBy('d.name', 'ASC'),
                'attr' => [
                    'class' => 'grid grid-cols-1 gap-1 sm:grid-cols-2 lg:grid-cols-3',
                ],
            ])
            ->add('newDishes', TextType::class, [
                'label' => 'journal.form.new_dishes',
                'help' => 'journal.form.new_dishes_help',
                'mapped' => false,
                'required' => false,
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'journal.form.notes',
                'required' => false,
            ]);

        // Runs before the validation listener so that typed dishes count towards the "at least one dish" rule.
        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $eatenMeal = $event->getData();
            $newDishes = $event->getForm()
                ->get('newDishes')
                ->getData();

            if (! $eatenMeal instanceof EatenMeal || ! is_string($newDishes)) {
                return;
            }

            foreach ($this->dishResolver->splitNames($newDishes) as $name) {
                $eatenMeal->addDish($this->dishResolver->resolve($name));
            }
        }, 10);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => EatenMeal::class,
        ]);
    }
}
