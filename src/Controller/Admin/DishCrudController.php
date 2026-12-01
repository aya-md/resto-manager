<?php

namespace App\Controller\Admin;

use App\Entity\Dish;
use App\Enum\DishCategory;
use App\Service\UsageChecker;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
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
    public function __construct(private readonly UsageChecker $usage)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Dish::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Plat')
            ->setHelp(Crud::PAGE_INDEX, 'Un plat déjà commandé ne peut pas être supprimé : décochez « À la carte » pour le retirer (R3).')
            ->setEntityLabelInPlural('Plats')
            ->setDefaultSort(['category' => 'ASC', 'name' => 'ASC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        // « Supprimer » n'apparaît que si rien ne référence l'élément ; la clé étrangère reste la garantie.
        return $actions
            ->disable(Action::BATCH_DELETE)
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $action) => $action
                ->displayIf(fn (Dish $dish) => !$this->usage->isDishUsed($dish->getId())));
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
