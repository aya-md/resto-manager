<?php

namespace App\Controller\Admin;

use App\Entity\Ingredient;
use App\Enum\Unit;
use App\Service\UsageChecker;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Ingredient> */
final class IngredientCrudController extends AbstractCrudController
{
    public function __construct(private readonly UsageChecker $usage)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Ingredient::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Ingrédient')
            ->setEntityLabelInPlural('Ingrédients')
            ->setDefaultSort(['name' => 'ASC'])
            ->setHelp(Crud::PAGE_INDEX, 'Le stock et le coût moyen ne se modifient pas ici : ils évoluent par les achats, les commandes, les pertes et les inventaires.');
    }

    public function configureActions(Actions $actions): Actions
    {
        // « Supprimer » n'apparaît que si rien ne référence l'élément ; la clé étrangère reste la garantie.
        return $actions
            ->disable(Action::BATCH_DELETE)
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $action) => $action
                ->displayIf(fn (Ingredient $ingredient) => !$this->usage->isIngredientUsed($ingredient->getId())));
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Nom');
        // L'unité de base ne peut plus changer une fois créée : le stock perdrait son sens.
        yield ChoiceField::new('baseUnit', 'Unité de base')
            ->setChoices(EnumChoices::of([Unit::Gram, Unit::Milliliter, Unit::Piece]))
            ->setDisabled(Crud::PAGE_EDIT === $pageName);
        // Stock et coût en lecture seule (D4, R1).
        yield NumberField::new('stockQuantity', 'Stock')
            ->hideOnForm()
            ->formatValue(fn ($value, Ingredient $ingredient) => sprintf('%s %s', number_format((float) $value, 1, ',', ' '), $ingredient->getBaseUnit()?->label()));
        yield NumberField::new('alertThreshold', 'Seuil d\'alerte')
            ->setHelp('En unité de base. En dessous, l\'ingrédient est proposé au réapprovisionnement.');
        yield NumberField::new('unitCost', 'Coût moyen')
            ->hideOnForm()
            ->formatValue(fn ($value, Ingredient $ingredient) => null === $value
                ? 'Pas encore acheté'
                : sprintf('%s DH / %s', number_format((float) $value, 4, ',', ' '), $ingredient->getBaseUnit()?->label()));
        yield AssociationField::new('supplier', 'Fournisseur par défaut');
    }
}
