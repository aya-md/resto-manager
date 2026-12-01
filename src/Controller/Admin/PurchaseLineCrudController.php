<?php

namespace App\Controller\Admin;

use App\Entity\PurchaseLine;
use App\Enum\Unit;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;

/**
 * Formulaire d'une ligne d'achat, intégré au formulaire de l'achat (absent du menu).
 *
 * @extends AbstractCrudController<PurchaseLine>
 */
final class PurchaseLineCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return PurchaseLine::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('ingredient', 'Ingrédient');
        yield NumberField::new('quantity', 'Quantité livrée')->setNumDecimals(3);
        yield ChoiceField::new('unit', 'Unité')->setChoices(EnumChoices::of(Unit::cases()));
        yield MoneyField::new('unitPriceCents', 'Prix par unité')->setCurrency('MAD')->setStoredAsCents(true);
    }
}
