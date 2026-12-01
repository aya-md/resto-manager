<?php

namespace App\Controller;

use App\Entity\CustomerOrder;
use App\Entity\Dish;
use App\Entity\OrderItem;
use App\Entity\SetMenu;
use App\Entity\User;
use App\Enum\OrderItemStatus;
use App\Repository\CustomerOrderRepository;
use App\Repository\DishRepository;
use App\Repository\SetMenuRepository;
use App\Service\OrderService;
use App\Service\RecipeCalculator;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Écran de salle (niveau 3) : prise de commande, envoi en cuisine, service et clôture (R4).
 * Toutes les règles sont dans OrderService ; ce contrôleur ne fait que traduire les clics.
 */
#[Route('/salle')]
final class FloorController extends AbstractController
{
    /** 60 couverts, soit 15 tables de 4. */
    public const TABLE_COUNT = 15;

    public function __construct(
        private readonly CustomerOrderRepository $orders,
        private readonly DishRepository $dishes,
        private readonly SetMenuRepository $menus,
        private readonly OrderService $orderService,
        private readonly RecipeCalculator $recipes,
    ) {
    }

    #[Route('', name: 'floor_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('floor/index.html.twig');
    }

    /** Plan de salle seul : rechargé régulièrement dans un <turbo-frame> pour voir les plats prêts. */
    #[Route('/tables', name: 'floor_tables', methods: ['GET'])]
    public function tables(): Response
    {
        return $this->render('floor/_tables.html.twig', [
            'tables' => range(1, self::TABLE_COUNT),
            'openOrders' => $this->orders->findOpenByTable(),
        ]);
    }

    #[Route('/table/{table<\d+>}', name: 'floor_table', methods: ['GET'])]
    public function table(int $table): Response
    {
        $this->assertTableExists($table);

        $menu = $this->dishes->findActiveByCategory();
        $available = [];
        foreach ($menu as $group) {
            foreach ($group['dishes'] as $dish) {
                $available[$dish->getId()] = $this->recipes->isAvailable($dish);
            }
        }

        // Menus : pour chaque catégorie, les plats disponibles ; un menu est complet si aucune catégorie n'est vide.
        $setMenus = [];
        foreach ($this->menus->findBy(['active' => true], ['name' => 'ASC']) as $setMenu) {
            $groups = [];
            $complete = true;
            foreach ($setMenu->getCategories() as $category) {
                $choices = array_values(array_filter(
                    $setMenu->getDishes()->toArray(),
                    fn (Dish $dish) => $dish->getCategory() === $category && ($available[$dish->getId()] ?? false),
                ));
                $complete = $complete && [] !== $choices;
                $groups[] = ['category' => $category, 'dishes' => $choices];
            }
            $setMenus[] = ['menu' => $setMenu, 'groups' => $groups, 'complete' => $complete];
        }

        return $this->render('floor/table.html.twig', [
            'table' => $table,
            'order' => $this->orders->findOpenForTable($table),
            'menu' => $menu,
            'available' => $available,
            'setMenus' => $setMenus,
        ]);
    }

    #[Route('/table/{table<\d+>}/ouvrir', name: 'floor_open', methods: ['POST'])]
    public function open(int $table, Request $request): Response
    {
        return $this->handle($table, $request, function () use ($table): void {
            $this->orderService->openOrder($table, $this->currentUser());
        }, needsOpenOrder: false);
    }

    #[Route('/table/{table<\d+>}/plat', name: 'floor_add_dish', methods: ['POST'])]
    public function addDish(int $table, Request $request): Response
    {
        return $this->handle($table, $request, function (CustomerOrder $order) use ($request): void {
            $dish = $this->dishes->find($request->getPayload()->getInt('dish'));
            if (!$dish instanceof Dish) {
                throw new \DomainException('Plat introuvable.');
            }
            $this->orderService->addDish($order, $dish, max(1, $request->getPayload()->getInt('quantity', 1)));
        });
    }

    #[Route('/table/{table<\d+>}/menu', name: 'floor_add_menu', methods: ['POST'])]
    public function addSetMenu(int $table, Request $request): Response
    {
        return $this->handle($table, $request, function (CustomerOrder $order) use ($request): void {
            $menu = $this->menus->find($request->getPayload()->getInt('menu'));
            if (!$menu instanceof SetMenu) {
                throw new \DomainException('Menu introuvable.');
            }
            $ids = array_map('intval', $request->getPayload()->all('choices'));
            $this->orderService->addSetMenu($order, $menu, $this->dishes->findBy(['id' => $ids]));
        });
    }

    #[Route('/table/{table<\d+>}/envoyer', name: 'floor_send', methods: ['POST'])]
    public function send(int $table, Request $request): Response
    {
        return $this->handle($table, $request, function (CustomerOrder $order): void {
            $this->orderService->sendToKitchen($order, $this->currentUser());
            $this->addFlash('success', 'Commande envoyée en cuisine.');
        });
    }

    /** Servir un plat prêt, ou annuler un plat du panier ou envoyé (stock restitué, R4). */
    #[Route('/ligne/{id}/{action}', name: 'floor_item', methods: ['POST'], requirements: ['action' => 'serve|cancel'])]
    public function item(#[MapEntity(id: 'id')] OrderItem $item, string $action, Request $request): Response
    {
        $table = $item->getCustomerOrder()->getTableNumber();

        return $this->handle($table, $request, function () use ($item, $action): void {
            if ('serve' === $action) {
                $this->orderService->advance($item, OrderItemStatus::Served, $this->currentUser());

                return;
            }

            // R7 : en salle, on annule un plat du panier ou envoyé ; en préparation, c'est la cuisine.
            if (!\in_array($item->getStatus(), [OrderItemStatus::Draft, OrderItemStatus::Pending], true)) {
                throw new \DomainException('Ce plat est déjà en préparation : seule la cuisine peut l\'annuler.');
            }
            $this->orderService->cancelItem($item, $this->currentUser());
        });
    }

    #[Route('/table/{table<\d+>}/cloturer', name: 'floor_close', methods: ['POST'])]
    public function close(int $table, Request $request): Response
    {
        $response = $this->handle($table, $request, function (CustomerOrder $order) use ($table): void {
            $this->orderService->closeOrder($order);
            $this->addFlash('success', sprintf('Table %d clôturée.', $table));
        });

        // Table libérée : retour au plan de salle.
        return null === $this->orders->findOpenForTable($table)
            ? $this->redirectToRoute('floor_index', [], Response::HTTP_SEE_OTHER)
            : $response;
    }

    /**
     * Squelette commun des actions : jeton CSRF, commande ouverte de la table, erreurs métier
     * affichées en message, puis retour à la table (303, comme l'attend Turbo).
     */
    private function handle(int $table, Request $request, callable $action, bool $needsOpenOrder = true): Response
    {
        $this->assertTableExists($table);

        if (!$this->isCsrfTokenValid('floor-table-'.$table, $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $order = $this->orders->findOpenForTable($table);
            if ($needsOpenOrder && null === $order) {
                throw new \DomainException(sprintf('La table %d n\'a pas de commande ouverte.', $table));
            }
            $action($order);
        } catch (\DomainException $exception) {
            $this->addFlash('danger', $exception->getMessage());
        }

        return $this->redirectToRoute('floor_table', ['table' => $table], Response::HTTP_SEE_OTHER);
    }

    private function assertTableExists(int $table): void
    {
        if ($table < 1 || $table > self::TABLE_COUNT) {
            throw $this->createNotFoundException(sprintf('La table %d n\'existe pas.', $table));
        }
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
