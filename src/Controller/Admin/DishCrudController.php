<?php

namespace App\Controller\Admin;

use App\Entity\Dish;
use App\Enum\DishCategory;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Dish> */
final class DishCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Dish::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Plat')
            ->setEntityLabelInPlural('Plats')
            ->setDefaultSort(['category' => 'ASC', 'name' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Nom');
        yield ChoiceField::new('category', 'Catégorie')->setChoices(EnumChoices::of(DishCategory::cases()));
        yield MoneyField::new('priceCents', 'Prix de vente')->setCurrency('MAD')->setStoredAsCents(true);
        yield BooleanField::new('active', 'À la carte')
            ->setHelp('Décochez pour retirer le plat de la carte de saison sans le supprimer (R3).');
        yield CollectionField::new('lines', 'Fiche technique (pour une portion)')
            ->useEntryCrudForm(DishLineCrudController::class)
            ->hideOnIndex();
    }
}
