<?php

namespace App\Controller\Admin;

use App\Entity\StockMovement;
use App\Enum\LossReason;
use App\Enum\StockMovementType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Journal de stock en lecture seule : un mouvement ne se modifie jamais (R15).
 *
 * @extends AbstractCrudController<StockMovement>
 */
final class StockMovementCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return StockMovement::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Mouvement de stock')
            ->setEntityLabelInPlural('Mouvements de stock')
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::EDIT, Action::DELETE);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('ingredient');
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('createdAt', 'Date');
        yield AssociationField::new('ingredient', 'Ingrédient');
        yield ChoiceField::new('type', 'Type')->setChoices(EnumChoices::of(StockMovementType::cases()));
        yield NumberField::new('quantity', 'Quantité')
            ->formatValue(fn ($value, StockMovement $movement) => sprintf('%+.1f %s', $value, $movement->getIngredient()->getBaseUnit()?->label()));
        yield NumberField::new('value', 'Valeur (DH)')->setNumDecimals(2);
        yield ChoiceField::new('lossReason', 'Motif')->setChoices(EnumChoices::of(LossReason::cases()));
        yield TextField::new('comment', 'Commentaire');
        yield AssociationField::new('createdBy', 'Par');
    }
}
