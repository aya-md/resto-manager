<?php

namespace App\Controller\Admin;

use App\Entity\SetMenu;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<SetMenu> */
final class SetMenuCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return SetMenu::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Menu')
            ->setEntityLabelInPlural('Menus')
            ->setHelp(Crud::PAGE_EDIT, 'Le client choisit un plat par catégorie présente dans le menu (Q3).');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Nom');
        yield MoneyField::new('priceCents', 'Prix du menu')->setCurrency('MAD')->setStoredAsCents(true);
        yield BooleanField::new('active', 'Proposé');
        yield AssociationField::new('dishes', 'Plats proposés');
    }
}
