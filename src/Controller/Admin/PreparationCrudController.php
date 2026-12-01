<?php

namespace App\Controller\Admin;

use App\Entity\Preparation;
use App\Enum\Unit;
use App\Service\UsageChecker;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Preparation> */
final class PreparationCrudController extends AbstractCrudController
{
    public function __construct(private readonly UsageChecker $usage)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Preparation::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Préparation de base')
            ->setHelp(Crud::PAGE_INDEX, 'Une préparation utilisée dans une fiche technique ne peut pas être supprimée.')
            ->setEntityLabelInPlural('Préparations de base')
            ->setDefaultSort(['name' => 'ASC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        // « Supprimer » n'apparaît que si rien ne référence l'élément ; la clé étrangère reste la garantie.
        return $actions
            ->disable(Action::BATCH_DELETE)
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $action) => $action
                ->displayIf(fn (Preparation $preparation) => !$this->usage->isPreparationUsed($preparation->getId())));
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
