<?php

namespace App\Controller\Admin;

use App\Entity\DishLine;
use App\Enum\Unit;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;

/**
 * Formulaire d'une ligne de fiche technique, intégré au formulaire du plat (absent du menu).
 *
 * @extends AbstractCrudController<DishLine>
 */
final class DishLineCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return DishLine::class;
    }

    public function configureFields(string $pageName): iterable
    {
        // Exactement l'un des deux (MODELE.md, choix 4) : vérifié par la validation de DishLine.
        yield AssociationField::new('ingredient', 'Ingrédient')->setRequired(false);
        yield AssociationField::new('preparation', 'ou préparation de base')->setRequired(false);
        yield NumberField::new('quantity', 'Quantité par portion')->setNumDecimals(3);
        yield ChoiceField::new('unit', 'Unité')->setChoices(EnumChoices::of(Unit::cases()));
    }
}
