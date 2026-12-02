<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

/**
 * Back-office du gérant (niveau 1, D5) : carte, fiches techniques, stock et achats.
 */
#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
final class DashboardController extends AbstractDashboardController
{
    public function __construct(private readonly AdminUrlGenerator $urlGenerator)
    {
    }

    public function index(): Response
    {
        // Le tableau de bord métier arrivera au niveau 3 ; en attendant, on ouvre la carte.
        return $this->redirect($this->urlGenerator->setController(DishCrudController::class)->generateUrl());
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('Resto Agadir — Gestion');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToRoute('Tableau de bord', 'fa fa-chart-line', 'dashboard');

        yield MenuItem::section('Carte');
        yield MenuItem::linkTo(DishCrudController::class, 'Plats', 'fa fa-utensils');
        yield MenuItem::linkTo(SetMenuCrudController::class, 'Menus', 'fa fa-list');
        yield MenuItem::linkTo(PreparationCrudController::class, 'Préparations de base', 'fa fa-blender');

        yield MenuItem::section('Stock et achats');
        yield MenuItem::linkTo(IngredientCrudController::class, 'Ingrédients', 'fa fa-carrot');
        yield MenuItem::linkTo(SupplierCrudController::class, 'Fournisseurs', 'fa fa-truck');
        yield MenuItem::linkTo(PurchaseCrudController::class, 'Achats', 'fa fa-cart-shopping');
        yield MenuItem::linkTo(StockMovementCrudController::class, 'Mouvements de stock', 'fa fa-right-left');
        yield MenuItem::linkToRoute('Inventaires', 'fa fa-clipboard-check', 'inventory_index');

        yield MenuItem::section('Salle');
        yield MenuItem::linkTo(CustomerOrderCrudController::class, 'Commandes', 'fa fa-receipt');
        yield MenuItem::linkTo(UserCrudController::class, 'Comptes', 'fa fa-users');
    }
}
