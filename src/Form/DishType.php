<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Dish;
use App\Enum\DishCategory;
use App\Enum\DishKind;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<Dish>
 */
class DishType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'dish.form.name',
            ])
            ->add('kind', EnumType::class, [
                'class' => DishKind::class,
                'label' => 'dish.form.kind',
                'expanded' => true,
                'choice_label' => static fn (DishKind $kind): string => $kind->getTranslationKey(),
                'attr' => [
                    'class' => 'flex flex-wrap gap-4',
                ],
            ])
            ->add('category', EnumType::class, [
                'class' => DishCategory::class,
                'label' => 'dish.form.category',
                'help' => 'dish.form.category_help',
                'required' => false,
                'placeholder' => 'dish.form.category_placeholder',
                'choice_label' => static fn (DishCategory $category): string => $category->getTranslationKey(),
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'dish.form.notes',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Dish::class,
        ]);
    }
}
