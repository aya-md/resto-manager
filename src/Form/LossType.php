<?php

namespace App\Form;

use App\Entity\Ingredient;
use App\Enum\LossReason;
use App\Enum\Unit;
use App\Repository\IngredientRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Formulaire de déclaration d'une perte (Q2). Les données sont un simple tableau, pas une entité.
 */
final class LossType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('ingredient', EntityType::class, [
                'label' => 'Ingrédient',
                'class' => Ingredient::class,
                'query_builder' => fn (IngredientRepository $repository) => $repository->createQueryBuilder('i')->orderBy('i.name', 'ASC'),
                'placeholder' => 'Choisir un ingrédient…',
                'constraints' => [new Assert\NotNull(message: 'Choisissez un ingrédient.')],
            ])
            ->add('quantity', NumberType::class, [
                'label' => 'Quantité perdue',
                'scale' => 3,
                'html5' => true,
                'attr' => ['step' => 'any', 'min' => 0],
                'constraints' => [new Assert\NotNull(), new Assert\Positive(message: 'La quantité doit être supérieure à zéro.')],
            ])
            ->add('unit', EnumType::class, [
                'label' => 'Unité',
                'class' => Unit::class,
                'choice_label' => fn (Unit $unit) => $unit->label(),
                'constraints' => [new Assert\NotNull(message: 'Choisissez une unité.')],
            ])
            ->add('reason', EnumType::class, [
                'label' => 'Motif',
                'class' => LossReason::class,
                'choice_label' => fn (LossReason $reason) => $reason->label(),
                'expanded' => true,
                'constraints' => [new Assert\NotNull(message: 'Choisissez un motif.')],
            ])
            ->add('comment', TextType::class, [
                'label' => 'Commentaire (facultatif)',
                'required' => false,
            ]);
    }
}
