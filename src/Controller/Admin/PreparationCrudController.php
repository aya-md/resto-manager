<?php

namespace App\Controller\Admin;

use App\Entity\Preparation;
use App\Enum\Unit;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Preparation> */
final class PreparationCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Preparation::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Préparation de base')
            ->setEntityLabelInPlural('Préparations de base')
            ->setDefaultSort(['name' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Nom');
        yield NumberField::new('yieldQuantity', 'Rendement')->setNumDecimals(3)
            ->setHelp('Quantité produite par une recette, par exemple 2 pour « 2 l de sauce ».');
        yield ChoiceField::new('yieldUnit', 'Unité du rendement')->setChoices(EnumChoices::of(Unit::cases()));
        yield CollectionField::new('lines', 'Ingrédients')
            ->useEntryCrudForm(PreparationLineCrudController::class)
            ->hideOnIndex();
    }
}
