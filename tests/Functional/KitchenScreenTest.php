<?php

namespace App\Tests\Functional;

use App\Entity\Dish;
use App\Entity\DishLine;
use App\Entity\Ingredient;
use App\Entity\OrderItem;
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
 * Écran cuisine (R7) : la cuisine voit les plats envoyés et les fait avancer.
 */
final class KitchenScreenTest extends WebTestCase
{
    private KernelBrowser $client;
    private User $cook;
    private int $itemId;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);

        $waiter = (new User())->setEmail('serveur@test.local')->setFullName('Karim')->setRoles([User::ROLE_WAITER])->setPassword('inutile-ici');
        $this->cook = (new User())->setEmail('cuisine@test.local')->setFullName('Youssef')->setRoles([User::ROLE_KITCHEN])->setPassword('inutile-ici');
        $tea = (new Ingredient())->setName('Thé vert')->setBaseUnit(Unit::Gram);
        $supplier = (new Supplier())->setName('Grossiste');
        $purchase = (new Purchase($supplier, new \DateTimeImmutable()))
            ->addLine((new PurchaseLine())->setIngredient($tea)->setQuantity(1.0)->setUnit(Unit::Kilogram)->setUnitPriceCents(12000));
        $dish = (new Dish())->setName('Thé à la menthe')->setCategory(DishCategory::Drink)->setPriceCents(1500)
            ->addLine((new DishLine())->setIngredient($tea)->setQuantity(5.0)->setUnit(Unit::Gram));
        foreach ([$waiter, $this->cook, $tea, $supplier, $purchase, $dish] as $entity) {
            $entityManager->persist($entity);
        }
        $container->get(PurchaseReceiver::class)->receive($purchase);

        // Une table commande deux thés, envoyés en cuisine.
        $orders = $container->get(OrderService::class);
        $order = $orders->openOrder(9, $waiter);
        $this->itemId = $orders->addDish($order, $dish, 2)->getId();
        $orders->sendToKitchen($order, $waiter);
    }

    public function testTheKitchenSeesTheDishesSentAndCanStartThem(): void
    {
        $this->client->loginUser($this->cook);

        $crawler = $this->client->request('GET', '/cuisine/tableau');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.ticket', 'Table 9');
        self::assertSelectorTextContains('.ticket .dish', '2 × Thé à la menthe');

        $this->client->submit($crawler->selectButton('Commencer')->form());

        self::assertResponseRedirects();
        $item = static::getContainer()->get(EntityManagerInterface::class)->find(OrderItem::class, $this->itemId);
        self::assertSame(OrderItemStatus::InProgress, $item->getStatus());
    }

    public function testAWaiterCannotOpenTheKitchenBoard(): void
    {
        $waiter = static::getContainer()->get(EntityManagerInterface::class)->getRepository(User::class)->findOneBy(['email' => 'serveur@test.local']);
        $this->client->loginUser($waiter);

        $this->client->request('GET', '/cuisine/tableau');

        self::assertResponseStatusCodeSame(403);
    }
}
