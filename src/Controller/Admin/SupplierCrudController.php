<?php

namespace App\Controller\Admin;

use App\Entity\Supplier;
use App\Service\UsageChecker;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TelephoneField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Supplier> */
final class SupplierCrudController extends AbstractCrudController
{
    public function __construct(private readonly UsageChecker $usage)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Supplier::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Fournisseur')
            ->setHelp(Crud::PAGE_INDEX, 'Un fournisseur qui a des achats ne peut pas être supprimé (R10).')
            ->setEntityLabelInPlural('Fournisseurs')
            ->setDefaultSort(['name' => 'ASC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        // « Supprimer » n'apparaît que si rien ne référence l'élément ; la clé étrangère reste la garantie.
        return $actions
            ->disable(Action::BATCH_DELETE)
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $action) => $action
                ->displayIf(fn (Supplier $supplier) => !$this->usage->isSupplierUsed($supplier->getId())));
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Nom');
        yield EmailField::new('email', 'E-mail');
        yield TelephoneField::new('phone', 'Téléphone');
    }
}
