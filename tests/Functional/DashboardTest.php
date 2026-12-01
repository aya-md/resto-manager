<?php

namespace App\Tests\Functional;

use App\Entity\Dish;
use App\Entity\DishLine;
use App\Entity\Ingredient;
use App\Entity\Purchase;
use App\Entity\PurchaseLine;
use App\Entity\Supplier;
use App\Entity\User;
use App\Enum\DishCategory;
use App\Enum\OrderItemStatus;
use App\Enum\Unit;
use App\Service\OrderService;
use App\Service\PurchaseReceiver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tableau de bord du gérant (niveau 3) : ventes, marges et réapprovisionnement.
 */
final class DashboardTest extends WebTestCase
{
    private KernelBrowser $client;
    private User $manager;
    private User $waiter;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);

        $this->manager = (new User())->setEmail('gerant@test.local')->setFullName('Samira')->setRoles([User::ROLE_MANAGER])->setPassword('inutile-ici');
        $this->waiter = (new User())->setEmail('serveur@test.local')->setFullName('Karim')->setRoles([User::ROLE_WAITER])->setPassword('inutile-ici');
        // 1 kg acheté, seuil à 2 kg : l'ingrédient doit apparaître dans le réapprovisionnement.
        $tea = (new Ingredient())->setName('Thé vert')->setBaseUnit(Unit::Gram)->setAlertThreshold(2000.0);
        $supplier = (new Supplier())->setName('Grossiste Souss');
        $tea->setSupplier($supplier);
        $purchase = (new Purchase($supplier, new \DateTimeImmutable()))
            ->addLine((new PurchaseLine())->setIngredient($tea)->setQuantity(1.0)->setUnit(Unit::Kilogram)->setUnitPriceCents(12000));
        $dish = (new Dish())->setName('Thé à la menthe')->setCategory(DishCategory::Drink)->setPriceCents(1500)
            ->addLine((new DishLine())->setIngredient($tea)->setQuantity(5.0)->setUnit(Unit::Gram));
        foreach ([$this->manager, $this->waiter, $tea, $supplier, $purchase, $dish] as $entity) {
            $entityManager->persist($entity);
        }
        $container->get(PurchaseReceiver::class)->receive($purchase);

        // Trois thés servis.
        $orders = $container->get(OrderService::class);
        $order = $orders->openOrder(2, $this->waiter);
        $item = $orders->addDish($order, $dish, 3);
        $orders->sendToKitchen($order);
        foreach ([OrderItemStatus::InProgress, OrderItemStatus::Ready, OrderItemStatus::Served] as $status) {
            $orders->advance($item, $status);
        }
    }

    public function testTheManagerSeesSalesMarginsAndRestockSuggestions(): void
    {
        $this->client->loginUser($this->manager);

        $this->client->request('GET', '/tableau-de-bord');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.best-sellers', 'Thé à la menthe');
        self::assertSelectorTextContains('.best-sellers', '3 vendus');
        self::assertSelectorTextContains('.margins', 'Thé à la menthe');
        self::assertSelectorTextContains('.restock', 'Grossiste Souss');
        self::assertSelectorTextContains('.restock', 'Thé vert');
    }

    public function testAWaiterCannotSeeTheDashboard(): void
    {
        $this->client->loginUser($this->waiter);

        $this->client->request('GET', '/tableau-de-bord');

        self::assertResponseStatusCodeSame(403);
    }
}
