<?php

namespace App\Controller\Admin;

use App\Entity\PreparationLine;
use App\Enum\Unit;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;

/**
 * Formulaire d'une ligne de préparation, intégré au formulaire de la préparation (absent du menu).
 *
 * @extends AbstractCrudController<PreparationLine>
 */
final class PreparationLineCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return PreparationLine::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('ingredient', 'Ingrédient');
        yield NumberField::new('quantity', 'Quantité')->setNumDecimals(3);
        yield ChoiceField::new('unit', 'Unité')->setChoices(EnumChoices::of(Unit::cases()));
    }
}
