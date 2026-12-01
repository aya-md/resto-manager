<?php

namespace App\Tests\Integration;

use App\Entity\CustomerOrder;
use App\Entity\Dish;
use App\Entity\DishLine;
use App\Entity\Ingredient;
use App\Entity\Preparation;
use App\Entity\PreparationLine;
use App\Entity\Purchase;
use App\Entity\PurchaseLine;
use App\Entity\SetMenu;
use App\Entity\StockMovement;
use App\Entity\Supplier;
use App\Entity\User;
use App\Enum\DishCategory;
use App\Enum\OrderItemStatus;
use App\Enum\StockMovementType;
use App\Enum\Unit;
use App\Exception\DishUnavailableException;
use App\Service\OrderService;
use App\Service\PurchaseReceiver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Prise de commande, envoi en cuisine et annulation avec une vraie base (D3, R4, Q3, Q4).
 *
 * Données : une pizza (pâte + sauce tomate + mozzarella + huile), une salade de tomates
 * et une salade d'orange, achetées au début de chaque test.
 */
final class OrderServiceTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private OrderService $orders;
    private User $waiter;

    /** @var array<string, Ingredient> */
    private array $ingredients = [];
    private Dish $pizza;
    private Dish $tomatoSalad;
    private Dish $orangeSalad;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->orders = self::getContainer()->get(OrderService::class);

        $this->waiter = (new User())->setEmail('serveur1@resto.test')->setFullName('Karim')->setRoles([User::ROLE_WAITER])->setPassword('inutile-ici');
        $this->entityManager->persist($this->waiter);

        $this->buildMenuAndStock();
    }

    private function buildMenuAndStock(): void
    {
        foreach ([
            'Farine' => Unit::Gram, 'Eau' => Unit::Milliliter, 'Mozzarella' => Unit::Gram,
            'Tomate' => Unit::Gram, 'Huile d\'olive' => Unit::Milliliter, 'Orange' => Unit::Piece,
        ] as $name => $baseUnit) {
            $this->ingredients[$name] = (new Ingredient())->setName($name)->setBaseUnit($baseUnit);
            $this->entityManager->persist($this->ingredients[$name]);
        }

        $dough = (new Preparation())->setName('Pâte à pizza')->setYieldQuantity(1000.0)->setYieldUnit(Unit::Gram)
            ->addLine((new PreparationLine())->setIngredient($this->ingredients['Farine'])->setQuantity(600.0)->setUnit(Unit::Gram))
            ->addLine((new PreparationLine())->setIngredient($this->ingredients['Eau'])->setQuantity(400.0)->setUnit(Unit::Milliliter));
        $sauce = (new Preparation())->setName('Sauce tomate')->setYieldQuantity(2.0)->setYieldUnit(Unit::Liter)
            ->addLine((new PreparationLine())->setIngredient($this->ingredients['Tomate'])->setQuantity(1.5)->setUnit(Unit::Kilogram))
            ->addLine((new PreparationLine())->setIngredient($this->ingredients['Huile d\'olive'])->setQuantity(50.0)->setUnit(Unit::Milliliter));

        // Par pizza : 150 g farine, 100 ml eau, 75 g tomate, 80 g mozzarella, 7,5 ml huile.
        $this->pizza = (new Dish())->setName('Pizza margherita')->setCategory(DishCategory::Main)->setPriceCents(7500)
            ->addLine((new DishLine())->setPreparation($dough)->setQuantity(250.0)->setUnit(Unit::Gram))
            ->addLine((new DishLine())->setPreparation($sauce)->setQuantity(10.0)->setUnit(Unit::Centiliter))
            ->addLine((new DishLine())->setIngredient($this->ingredients['Mozzarella'])->setQuantity(80.0)->setUnit(Unit::Gram))
            ->addLine((new DishLine())->setIngredient($this->ingredients['Huile d\'olive'])->setQuantity(5.0)->setUnit(Unit::Milliliter));
        $this->tomatoSalad = (new Dish())->setName('Salade de tomates')->setCategory(DishCategory::Starter)->setPriceCents(3000)
            ->addLine((new DishLine())->setIngredient($this->ingredients['Tomate'])->setQuantity(150.0)->setUnit(Unit::Gram))
            ->addLine((new DishLine())->setIngredient($this->ingredients['Huile d\'olive'])->setQuantity(5.0)->setUnit(Unit::Milliliter));
        $this->orangeSalad = (new Dish())->setName('Salade d\'orange')->setCategory(DishCategory::Dessert)->setPriceCents(2500)
            ->addLine((new DishLine())->setIngredient($this->ingredients['Orange'])->setQuantity(1.0)->setUnit(Unit::Piece));

        foreach ([$dough, $sauce, $this->pizza, $this->tomatoSalad, $this->orangeSalad] as $entity) {
            $this->entityManager->persist($entity);
        }

        // Le stock n'entre que par un achat réceptionné (R1).
        $supplier = (new Supplier())->setName('Grossiste');
        $purchase = new Purchase($supplier, new \DateTimeImmutable());
        foreach ([
            ['Farine', 10.0, Unit::Kilogram, 1000],          // 0,01 DH/g
            ['Eau', 10.0, Unit::Liter, 10],                  // 0,0001 DH/ml
            ['Mozzarella', 2.0, Unit::Kilogram, 12000],      // 0,12 DH/g → 25 pizzas au maximum
            ['Tomate', 10.0, Unit::Kilogram, 850],           // 0,0085 DH/g
            ['Huile d\'olive', 1.0, Unit::Liter, 8000],      // 0,08 DH/ml
            ['Orange', 20.0, Unit::Piece, 200],              // 2 DH/pièce
        ] as [$name, $quantity, $unit, $priceCents]) {
            $purchase->addLine((new PurchaseLine())->setIngredient($this->ingredients[$name])->setQuantity($quantity)->setUnit($unit)->setUnitPriceCents($priceCents));
        }
        $this->entityManager->persist($supplier);
        $this->entityManager->persist($purchase);

        self::getContainer()->get(PurchaseReceiver::class)->receive($purchase);
    }

    private function stockOf(string $name): float
    {
        return $this->ingredients[$name]->getStockQuantity();
    }

    private function newOrder(int $table = 4): CustomerOrder
    {
        return $this->orders->openOrder($table, $this->waiter);
    }

    public function testATableCannotHaveTwoOpenOrders(): void
    {
        $this->newOrder(7);

        $this->expectException(\DomainException::class);

        $this->newOrder(7);
    }

    public function testSendingToTheKitchenDecrementsEveryIngredientIncludingThroughPreparations(): void
    {
        $order = $this->newOrder();
        $this->orders->addDish($order, $this->pizza, 2);
        $this->orders->addDish($order, $this->tomatoSalad, 1);

        $this->orders->sendToKitchen($order, $this->waiter);

        self::assertEqualsWithDelta(10000 - 300, $this->stockOf('Farine'), 0.000001);
        self::assertEqualsWithDelta(10000 - 200, $this->stockOf('Eau'), 0.000001);
        self::assertEqualsWithDelta(2000 - 160, $this->stockOf('Mozzarella'), 0.000001);
        // Tomate : 2 × 75 g (sauce des pizzas) + 150 g (salade) = 300 g
        self::assertEqualsWithDelta(10000 - 300, $this->stockOf('Tomate'), 0.000001);
        // Huile : 2 × 7,5 ml (pizzas) + 5 ml (salade) = 20 ml
        self::assertEqualsWithDelta(1000 - 20, $this->stockOf('Huile d\'olive'), 0.000001);

        $pending = $order->getItemsWithStatus(OrderItemStatus::Pending);
        self::assertCount(2, $pending);
        // Coût figé à l'envoi (Q1) : 12,3475 DH par pizza
        self::assertEqualsWithDelta(12.3475, $pending[0]->getUnitCost(), 0.000001);
    }

    public function testEachConsumptionIsTracedToItsOrderItem(): void
    {
        $order = $this->newOrder();
        $pizza = $this->orders->addDish($order, $this->pizza, 1);

        $this->orders->sendToKitchen($order);

        $movements = $this->entityManager->getRepository(StockMovement::class)->findBy(['orderItem' => $pizza]);
        // 5 ingrédients bruts : farine, eau, tomate, mozzarella, huile
        self::assertCount(5, $movements);
        foreach ($movements as $movement) {
            self::assertSame(StockMovementType::Consumption, $movement->getType());
        }
    }

    public function testADishThatCannotBeMadeIsRefusedWhenAdded(): void
    {
        // 2 kg de mozzarella = 25 pizzas au maximum.
        $this->expectException(DishUnavailableException::class);

        $this->orders->addDish($this->newOrder(), $this->pizza, 26);
    }

    public function testSendingIsRefusedAsAWholeWhenTheCombinedNeedExceedsTheStock(): void
    {
        $order = $this->newOrder();
        $this->orders->addDish($order, $this->pizza, 20);   // 1600 g : possible seul
        $this->orders->addDish($order, $this->pizza, 10);   //  800 g : possible seul

        try {
            $this->orders->sendToKitchen($order);
            self::fail('L\'envoi aurait dû être refusé : 2400 g de mozzarella pour 2000 g en stock.');
        } catch (DishUnavailableException $exception) {
            self::assertSame(['Pizza margherita'], $exception->dishNames);
        }

        // Rien n'a bougé : ni le stock, ni les statuts.
        self::assertEqualsWithDelta(2000.0, $this->stockOf('Mozzarella'), 0.000001);
        self::assertCount(2, $order->getItemsWithStatus(OrderItemStatus::Draft));
    }

    public function testAnInactiveDishCannotBeOrdered(): void
    {
        $this->pizza->setActive(false);

        $this->expectException(\DomainException::class);

        $this->orders->addDish($this->newOrder(), $this->pizza);
    }

    public function testCancellingADishSentToTheKitchenPutsTheStockBack(): void
    {
        $order = $this->newOrder();
        $pizza = $this->orders->addDish($order, $this->pizza, 1);
        $this->orders->sendToKitchen($order);

        $this->orders->cancelItem($pizza, $this->waiter);

        self::assertSame(OrderItemStatus::Cancelled, $pizza->getStatus());
        self::assertEqualsWithDelta(2000.0, $this->stockOf('Mozzarella'), 0.000001);
        self::assertEqualsWithDelta(1000.0, $this->stockOf('Huile d\'olive'), 0.000001);
    }

    public function testCancellingADishAlreadyInPreparationDoesNotPutTheStockBack(): void
    {
        $order = $this->newOrder();
        $pizza = $this->orders->addDish($order, $this->pizza, 1);
        $this->orders->sendToKitchen($order);
        $this->orders->advance($pizza, OrderItemStatus::InProgress);

        $this->orders->cancelItem($pizza);

        self::assertSame(OrderItemStatus::Cancelled, $pizza->getStatus());
        self::assertEqualsWithDelta(2000 - 80, $this->stockOf('Mozzarella'), 0.000001);
    }

    public function testFullServiceThenClosingTheTable(): void
    {
        $order = $this->newOrder();
        $pizza = $this->orders->addDish($order, $this->pizza, 1);
        $this->orders->sendToKitchen($order);

        $this->orders->advance($pizza, OrderItemStatus::InProgress);
        $this->orders->advance($pizza, OrderItemStatus::Ready);
        $this->orders->advance($pizza, OrderItemStatus::Served);
        $this->orders->closeOrder($order);

        self::assertFalse($order->isOpen());
        // La table est libérée : on peut y ouvrir une nouvelle commande.
        self::assertTrue($this->newOrder(4)->isOpen());
    }

    public function testASetMenuSplitsItsPriceBetweenTheChosenDishes(): void
    {
        $menu = (new SetMenu())->setName('Menu du jour')->setPriceCents(12000)
            ->addDish($this->tomatoSalad)->addDish($this->pizza)->addDish($this->orangeSalad);
        $this->entityManager->persist($menu);

        $items = $this->orders->addSetMenu($this->newOrder(), $menu, [$this->tomatoSalad, $this->pizza, $this->orangeSalad]);

        // 120 DH répartis au prorata de 30 + 75 + 25 = 130 DH à la carte.
        self::assertSame([2769, 6923, 2308], array_map(fn ($item) => $item->getUnitPriceCents(), $items));
        self::assertSame($menu, $items[0]->getSetMenu());
    }

    public function testASetMenuNeedsExactlyOneDishPerCategory(): void
    {
        $menu = (new SetMenu())->setName('Menu du jour')->setPriceCents(12000)
            ->addDish($this->tomatoSalad)->addDish($this->pizza)->addDish($this->orangeSalad);
        $this->entityManager->persist($menu);

        $this->expectException(\DomainException::class);

        // Pas de dessert choisi.
        $this->orders->addSetMenu($this->newOrder(), $menu, [$this->tomatoSalad, $this->pizza]);
    }
}
