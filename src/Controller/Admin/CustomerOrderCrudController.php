<?php

namespace App\Controller\Admin;

use App\Entity\CustomerOrder;
use App\Enum\OrderStatus;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;

/**
 * Historique des commandes en lecture seule : elles se prennent sur l'écran de salle (niveau 3).
 *
 * @extends AbstractCrudController<CustomerOrder>
 */
final class CustomerOrderCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return CustomerOrder::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Commande')
            ->setEntityLabelInPlural('Commandes')
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::EDIT, Action::DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('createdAt', 'Ouverte le');
        yield IntegerField::new('tableNumber', 'Table');
        yield ChoiceField::new('status', 'Statut')->setChoices(EnumChoices::of(OrderStatus::cases()));
        yield AssociationField::new('waiter', 'Serveur');
        yield MoneyField::new('totalCents', 'Total')->setCurrency('MAD')->setStoredAsCents(true);
        yield DateTimeField::new('closedAt', 'Clôturée le');
    }
}
