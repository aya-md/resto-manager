<?php

namespace App\Controller\Admin;

use App\Entity\Purchase;
use App\Entity\User;
use App\Enum\PurchaseStatus;
use App\Service\PurchaseReceiver;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Achats : création et correction en brouillon, puis réception (R5). Un achat reçu n'est plus modifiable.
 *
 * @extends AbstractCrudController<Purchase>
 */
final class PurchaseCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly ClockInterface $clock,
        private readonly AdminUrlGenerator $urlGenerator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Purchase::class;
    }

    /** L'achat exige une date à sa création (R14) : on la fournit ici, le fournisseur est choisi dans le formulaire. */
    public function createEntity(string $entityFqcn): object
    {
        return new Purchase(null, $this->clock->now());
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Achat')
            ->setEntityLabelInPlural('Achats')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setHelp(Crud::PAGE_EDIT, 'Corrigez les quantités réellement livrées avant de réceptionner (R5).');
    }

    public function configureActions(Actions $actions): Actions
    {
        $isDraft = static fn (Purchase $purchase): bool => !$purchase->isReceived();

        $receive = Action::new('receive', 'Réceptionner', 'fa fa-check')
            ->linkToCrudAction('receive')
            ->displayIf($isDraft);

        return $actions
            ->add(Crud::PAGE_INDEX, $receive)
            ->add(Crud::PAGE_DETAIL, $receive)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->update(Crud::PAGE_INDEX, Action::EDIT, fn (Action $action) => $action->displayIf($isDraft))
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $action) => $action->displayIf($isDraft))
            ->update(Crud::PAGE_DETAIL, Action::EDIT, fn (Action $action) => $action->displayIf($isDraft))
            ->update(Crud::PAGE_DETAIL, Action::DELETE, fn (Action $action) => $action->displayIf($isDraft));
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('supplier', 'Fournisseur');
        yield ChoiceField::new('status', 'Statut')->setChoices(EnumChoices::of(PurchaseStatus::cases()))->hideOnForm();
        yield DateTimeField::new('createdAt', 'Créé le')->hideOnForm();
        yield DateTimeField::new('receivedAt', 'Réceptionné le')->hideOnForm();
        yield MoneyField::new('totalCents', 'Total')->setCurrency('MAD')->setStoredAsCents(true)->hideOnForm();
        yield CollectionField::new('lines', 'Lignes')
            ->useEntryCrudForm(PurchaseLineCrudController::class)
            ->hideOnIndex();
    }

    /**
     * Réception : stock, mouvements et coût moyen mis à jour dans une transaction (R5).
     * ⚠️ Action déclenchée par un lien (GET), comme toutes les actions EasyAdmin : voir R20.
     */
    #[AdminRoute('/{id}/receive')]
    public function receive(Purchase $purchase, PurchaseReceiver $receiver): Response
    {
        try {
            $user = $this->getUser();
            $receiver->receive($purchase, $user instanceof User ? $user : null);
            $this->addFlash('success', sprintf('%s réceptionné : stock et coûts moyens mis à jour.', $purchase));
        } catch (\DomainException $exception) {
            $this->addFlash('danger', $exception->getMessage());
        }

        return $this->redirect($this->urlGenerator->setController(self::class)->setAction(Action::INDEX)->generateUrl());
    }
}
