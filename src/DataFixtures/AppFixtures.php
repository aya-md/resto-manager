<?php

namespace App\DataFixtures;

use App\Entity\CustomerOrder;
use App\Entity\Dish;
use App\Entity\DishLine;
use App\Entity\Ingredient;
use App\Entity\Preparation;
use App\Entity\PreparationLine;
use App\Entity\Purchase;
use App\Entity\PurchaseLine;
use App\Entity\SetMenu;
use App\Entity\Supplier;
use App\Entity\User;
use App\Enum\DishCategory;
use App\Enum\LossReason;
use App\Enum\OrderItemStatus;
use App\Enum\Unit;
use App\Service\InventoryService;
use App\Service\LossRecorder;
use App\Service\OrderService;
use App\Service\PurchaseReceiver;
use App\Service\RecipeCalculator;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration (R8) : carte, stock et 14 jours d'historique, générés en passant
 * par nos propres services. Stock, mouvements et coûts sont donc cohérents par construction.
 */
final class AppFixtures extends Fixture
{
    /** Mot de passe commun aux comptes de démonstration (indiqué dans INSTALL.md, pas un secret). */
    public const DEMO_PASSWORD = 'demo1234';

    private const HISTORY_DAYS = 14;
    private const SERVICE_TIMES = ['12:00', '12:40', '13:20', '19:30', '20:15', '21:00'];

    private ObjectManager $manager;
    /** @var array<string, Supplier> */
    private array $suppliers = [];
    /** @var array<string, Ingredient> */
    private array $ingredients = [];
    /** @var array<string, Preparation> */
    private array $preparations = [];
    /** @var array<string, Dish> */
    private array $dishes = [];
    /** @var array<string, int> popularité de chaque plat */
    private array $weights = [];
    /** @var list<SetMenu> */
    private array $menus = [];
    /** @var array<string, User> */
    private array $users = [];

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly PurchaseReceiver $purchaseReceiver,
        private readonly OrderService $orders,
        private readonly LossRecorder $losses,
        private readonly InventoryService $inventories,
        private readonly RecipeCalculator $recipes,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $this->manager = $manager;
        // Historique « aléatoire » mais identique à chaque chargement.
        mt_srand(2026);
        $today = new \DateTimeImmutable('today');

        try {
            $this->createUsers();
            $this->createCatalog();
            $manager->flush();

            $this->receivePurchases($today->modify('-'.self::HISTORY_DAYS.' days')->setTime(8, 0), false);

            for ($daysAgo = self::HISTORY_DAYS; $daysAgo >= 1; --$daysAgo) {
                $this->simulateDay($today->modify("-{$daysAgo} days"), $daysAgo);
            }

            $this->prepareDemoSituations($today->modify('-1 day')->setTime(23, 45));
        } finally {
            // Retour à l'heure réelle, même en cas d'erreur.
            Clock::set(new NativeClock());
        }

        $this->createTodaysService();
    }

    private function at(\DateTimeImmutable $moment): void
    {
        // Toutes nos horloges lisent l'horloge globale : les services datent donc leurs données ici.
        Clock::set(new MockClock($moment));
    }

    private function createUsers(): void
    {
        foreach ([
            'manager' => ['gerant@resto.test', 'Samira Benali', User::ROLE_MANAGER],
            'waiter1' => ['serveur1@resto.test', 'Karim Idrissi', User::ROLE_WAITER],
            'waiter2' => ['serveur2@resto.test', 'Nadia El Amrani', User::ROLE_WAITER],
            'kitchen' => ['cuisine@resto.test', 'Youssef Ait Lahcen', User::ROLE_KITCHEN],
        ] as $key => [$email, $fullName, $role]) {
            $user = (new User())->setEmail($email)->setFullName($fullName)->setRoles([$role]);
            $user->setPassword($this->passwordHasher->hashPassword($user, self::DEMO_PASSWORD));
            $this->manager->persist($user);
            $this->users[$key] = $user;
        }
    }

    private function createCatalog(): void
    {
        foreach (DemoCatalog::SUPPLIERS as $key => [$name, $email, $phone]) {
            $this->suppliers[$key] = (new Supplier())->setName($name)->setEmail($email)->setPhone($phone);
            $this->manager->persist($this->suppliers[$key]);
        }

        foreach (DemoCatalog::INGREDIENTS as $name => [$baseUnit, $supplierKey, $threshold]) {
            $this->ingredients[$name] = (new Ingredient())
                ->setName($name)
                ->setBaseUnit(Unit::from($baseUnit))
                ->setAlertThreshold($threshold)
                ->setSupplier($this->suppliers[$supplierKey]);
            $this->manager->persist($this->ingredients[$name]);
        }

        foreach (DemoRecipes::PREPARATIONS as $name => [$yield, $yieldUnit, $lines]) {
            $preparation = (new Preparation())->setName($name)->setYieldQuantity($yield)->setYieldUnit(Unit::from($yieldUnit));
            foreach ($lines as [$ingredient, $quantity, $unit]) {
                $preparation->addLine((new PreparationLine())->setIngredient($this->ingredients[$ingredient])->setQuantity($quantity)->setUnit(Unit::from($unit)));
            }
            $this->manager->persist($preparation);
            $this->preparations[$name] = $preparation;
        }

        foreach (DemoRecipes::DISHES as $name => [$category, $priceCents, $weight, $lines]) {
            $dish = (new Dish())->setName($name)->setCategory(DishCategory::from($category))->setPriceCents($priceCents);
            foreach ($lines as [$component, $quantity, $unit]) {
                $line = (new DishLine())->setQuantity($quantity)->setUnit(Unit::from($unit));
                isset($this->preparations[$component])
                    ? $line->setPreparation($this->preparations[$component])
                    : $line->setIngredient($this->ingredients[$component]);
                $dish->addLine($line);
            }
            $this->manager->persist($dish);
            $this->dishes[$name] = $dish;
            $this->weights[$name] = $weight;
        }

        foreach (DemoRecipes::SET_MENUS as $name => [$priceCents, $dishNames]) {
            $menu = (new SetMenu())->setName($name)->setPriceCents($priceCents);
            foreach ($dishNames as $dishName) {
                $menu->addDish($this->dishes[$dishName]);
            }
            $this->manager->persist($menu);
            $this->menus[] = $menu;
        }
    }

    /** Un achat réceptionné par fournisseur : 1er achat, ou réassort à J-7 avec des prix en hausse de 10 %. */
    private function receivePurchases(\DateTimeImmutable $moment, bool $restock): void
    {
        $this->at($moment);

        $purchases = [];
        foreach (DemoCatalog::INGREDIENTS as $name => [, $supplierKey, , $unit, $priceCents, $firstQuantity, $restockQuantity]) {
            $quantity = $restock ? $restockQuantity : $firstQuantity;
            if ($quantity <= 0) {
                continue;
            }

            $purchases[$supplierKey] ??= new Purchase($this->suppliers[$supplierKey], $moment);
            $purchases[$supplierKey]->addLine((new PurchaseLine())
                ->setIngredient($this->ingredients[$name])
                ->setQuantity($quantity)
                ->setUnit(Unit::from($unit))
                ->setUnitPriceCents($restock ? (int) round($priceCents * 1.1) : $priceCents));
        }

        foreach ($purchases as $purchase) {
            $this->manager->persist($purchase);
            $this->purchaseReceiver->receive($purchase, $this->users['manager']);
        }
    }

    private function simulateDay(\DateTimeImmutable $day, int $daysAgo): void
    {
        if (7 === $daysAgo) {
            $this->receivePurchases($day->setTime(8, 0), true);
        }

        foreach (self::SERVICE_TIMES as $time) {
            [$hour, $minute] = array_map('intval', explode(':', $time));
            $this->simulateTable($day->setTime($hour, $minute));
        }

        if (5 === $daysAgo) {
            $this->recordLoss('Œufs', 6, LossReason::Breakage, $day->setTime(15, 0), 'Plateau tombé à la livraison');
        }
        if (3 === $daysAgo) {
            $this->recordLoss('Poisson blanc (filet)', 400, LossReason::KitchenError, $day->setTime(16, 0), 'Cuisson ratée');
        }
        if (2 === $daysAgo) {
            $this->runInventory($day->setTime(23, 0));
        }
    }

    /** Une table : commande, envoi, préparation, service et clôture, minute par minute. */
    private function simulateTable(\DateTimeImmutable $start): void
    {
        $this->at($start);
        $waiter = 0 === mt_rand(0, 1) ? $this->users['waiter1'] : $this->users['waiter2'];
        $order = $this->orders->openOrder(mt_rand(1, 15), $waiter);

        if (1 === mt_rand(1, 4)) {
            $this->orderSetMenu($order);
        } else {
            $this->orderALaCarte($order, mt_rand(1, 4));
        }

        if ([] !== $order->getItemsWithStatus(OrderItemStatus::Draft)) {
            $this->at($start->modify('+5 minutes'));
            $this->orders->sendToKitchen($order, $waiter);

            foreach ([[10, OrderItemStatus::InProgress, 'kitchen'], [25, OrderItemStatus::Ready, 'kitchen'], [35, OrderItemStatus::Served, null]] as [$minutes, $status, $userKey]) {
                $this->at($start->modify("+{$minutes} minutes"));
                foreach ($order->getItems() as $item) {
                    if ($item->getStatus()->canBecome($status)) {
                        $this->orders->advance($item, $status, null === $userKey ? $waiter : $this->users[$userKey]);
                    }
                }
            }
        }

        $this->at($start->modify('+75 minutes'));
        $this->orders->closeOrder($order);
    }

    private function orderALaCarte(CustomerOrder $order, int $guests): void
    {
        $counts = [];
        for ($guest = 0; $guest < $guests; ++$guest) {
            foreach ([[DishCategory::Starter, 60], [DishCategory::Main, 100], [DishCategory::Dessert, 40], [DishCategory::Drink, 80]] as [$category, $chance]) {
                if (mt_rand(1, 100) <= $chance) {
                    $name = $this->pickDish($category);
                    $counts[$name] = ($counts[$name] ?? 0) + 1;
                }
            }
        }

        foreach ($counts as $name => $quantity) {
            if ($this->canAdd($order, $this->dishes[$name], $quantity)) {
                $this->orders->addDish($order, $this->dishes[$name], $quantity);
            }
        }
    }

    private function orderSetMenu(CustomerOrder $order): void
    {
        $menu = $this->menus[mt_rand(0, \count($this->menus) - 1)];

        $choices = [];
        foreach ($menu->getCategories() as $category) {
            $candidates = array_values(array_filter(
                $menu->getDishes()->toArray(),
                fn (Dish $dish) => $dish->getCategory() === $category && $this->canAdd($order, $dish, 1, $choices),
            ));
            if ([] === $candidates) {
                // Une catégorie est épuisée : le client commande à la carte.
                $this->orderALaCarte($order, 1);

                return;
            }
            $choices[] = $candidates[mt_rand(0, \count($candidates) - 1)];
        }

        $this->orders->addSetMenu($order, $menu, $choices);
    }

    /** Tirage pondéré par la popularité : les meilleures ventes ressortent sur le tableau de bord. */
    private function pickDish(DishCategory $category): string
    {
        $candidates = array_filter($this->weights, fn (string $name) => $this->dishes[$name]->getCategory() === $category, \ARRAY_FILTER_USE_KEY);
        $draw = mt_rand(1, array_sum($candidates));
        foreach ($candidates as $name => $weight) {
            $draw -= $weight;
            if ($draw <= 0) {
                return $name;
            }
        }

        return array_key_first($candidates);
    }

    /**
     * Le plat peut-il s'ajouter au panier sans dépasser le stock, compte tenu de ce qui y est déjà ?
     * Évite qu'un envoi soit refusé pendant la génération de l'historique.
     *
     * @param list<Dish> $alsoChosen plats déjà choisis mais pas encore ajoutés (menus)
     */
    private function canAdd(CustomerOrder $order, Dish $dish, int $quantity, array $alsoChosen = []): bool
    {
        $lists = [$this->recipes->requirementsFor($dish, $quantity)];
        foreach ($order->getItemsWithStatus(OrderItemStatus::Draft) as $item) {
            $lists[] = $this->recipes->requirementsFor($item->getDish(), $item->getQuantity());
        }
        foreach ($alsoChosen as $chosen) {
            $lists[] = $this->recipes->requirementsFor($chosen, 1);
        }

        return $dish->isActive() && [] === $this->recipes->missingIngredients($this->recipes->merge(...$lists));
    }

    /** Perte plafonnée au stock disponible (une perte supérieure au stock serait refusée, Q4). */
    private function recordLoss(string $name, float $quantity, LossReason $reason, \DateTimeImmutable $moment, string $comment): void
    {
        $ingredient = $this->ingredients[$name];
        $quantity = min($quantity, $ingredient->getStockQuantity());
        if ($quantity <= 0) {
            return;
        }

        $this->at($moment);
        $this->losses->record($ingredient, $quantity, $ingredient->getBaseUnit(), $reason, $this->users['kitchen'], $comment);
    }

    /** Inventaire de fin de soirée : quelques écarts réalistes, dont un supérieur à 5 %. */
    private function runInventory(\DateTimeImmutable $moment): void
    {
        $this->at($moment);
        $inventory = $this->inventories->start($this->users['manager']);

        $countedRatios = ['Tomate' => 0.98, 'Oignon' => 0.92, 'Pomme de terre' => 0.97, 'Farine' => 1.01, 'Sel' => 1.0];
        foreach ($inventory->getLines() as $line) {
            $ratio = $countedRatios[(string) $line->getIngredient()] ?? null;
            if (null !== $ratio) {
                $line->setCountedQty(round($line->getTheoreticalQty() * $ratio));
            }
        }

        $this->at($moment->modify('+30 minutes'));
        $this->inventories->validate($inventory, $this->users['manager']);
    }

    /**
     * Situations visibles dès la connexion (R8) : un ingrédient en rupture, donc des plats
     * indisponibles, et des ingrédients sous leur seuil, donc des suggestions de réassort.
     */
    private function prepareDemoSituations(\DateTimeImmutable $moment): void
    {
        // Rupture : le lot de feuilles de brick est périmé → briouates et pastilla indisponibles.
        $brick = $this->ingredients['Feuilles de brick'];
        $this->recordLoss('Feuilles de brick', $brick->getStockQuantity(), LossReason::Expiry, $moment, 'Lot périmé');

        // Sous le seuil : menthe et citrons confits.
        foreach (['Menthe fraîche', 'Citron confit'] as $name) {
            $ingredient = $this->ingredients[$name];
            $excess = $ingredient->getStockQuantity() - $ingredient->getAlertThreshold() * 0.5;
            if ($excess > 0) {
                $this->recordLoss($name, floor($excess), LossReason::Expiry, $moment, 'Produit abîmé');
            }
        }
    }

    /** Service en cours, à l'heure réelle : de quoi remplir l'écran cuisine et l'écran de salle. */
    private function createTodaysService(): void
    {
        $karim = $this->users['waiter1'];
        $nadia = $this->users['waiter2'];

        $table3 = $this->orders->openOrder(3, $karim);
        foreach (['Salade marocaine' => 1, 'Tajine de kefta aux œufs' => 2, 'Thé à la menthe' => 2] as $name => $quantity) {
            if ($this->canAdd($table3, $this->dishes[$name], $quantity)) {
                $this->orders->addDish($table3, $this->dishes[$name], $quantity);
            }
        }
        if ([] !== $table3->getItemsWithStatus(OrderItemStatus::Draft)) {
            $this->orders->sendToKitchen($table3, $karim);
            // Le premier plat est déjà en préparation.
            $this->orders->advance($table3->getItems()->first(), OrderItemStatus::InProgress, $this->users['kitchen']);
        }

        $table8 = $this->orders->openOrder(8, $nadia);
        foreach (['Pizza margherita' => 1, 'Jus d\'orange pressé' => 1] as $name => $quantity) {
            if ($this->canAdd($table8, $this->dishes[$name], $quantity)) {
                $this->orders->addDish($table8, $this->dishes[$name], $quantity);
            }
        }
        if ([] !== $table8->getItemsWithStatus(OrderItemStatus::Draft)) {
            $this->orders->sendToKitchen($table8, $nadia);
        }

        // Table 12 : commande en cours de saisie, pas encore envoyée.
        $table12 = $this->orders->openOrder(12, $karim);
        if ($this->canAdd($table12, $this->dishes['Couscous aux sept légumes'], 2)) {
            $this->orders->addDish($table12, $this->dishes['Couscous aux sept légumes'], 2);
        }
    }
}
