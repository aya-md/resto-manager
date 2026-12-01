<?php

namespace App\Tests\Functional;

use App\Entity\CustomerOrder;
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
use App\Service\PurchaseReceiver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Écran de salle (R4, R7) : un serveur ouvre une table, commande, envoie en cuisine.
 */
final class FloorScreenTest extends WebTestCase
{
    private KernelBrowser $client;
    private int $teaId;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);

        $waiter = (new User())->setEmail('serveur@test.local')->setFullName('Karim')->setRoles([User::ROLE_WAITER])->setPassword('inutile-ici');
        $tea = (new Ingredient())->setName('Thé vert')->setBaseUnit(Unit::Gram);
        // Jamais acheté : le plat qui l'utilise est indisponible.
        $saffron = (new Ingredient())->setName('Safran')->setBaseUnit(Unit::Gram);
        $supplier = (new Supplier())->setName('Grossiste');
        $purchase = (new Purchase($supplier, new \DateTimeImmutable()))
            ->addLine((new PurchaseLine())->setIngredient($tea)->setQuantity(1.0)->setUnit(Unit::Kilogram)->setUnitPriceCents(12000));
        $mintTea = (new Dish())->setName('Thé à la menthe')->setCategory(DishCategory::Drink)->setPriceCents(1500)
            ->addLine((new DishLine())->setIngredient($tea)->setQuantity(5.0)->setUnit(Unit::Gram));
        $saffronTea = (new Dish())->setName('Thé au safran')->setCategory(DishCategory::Drink)->setPriceCents(2500)
            ->addLine((new DishLine())->setIngredient($saffron)->setQuantity(0.1)->setUnit(Unit::Gram));
        foreach ([$waiter, $tea, $saffron, $supplier, $purchase, $mintTea, $saffronTea] as $entity) {
            $entityManager->persist($entity);
        }
        $container->get(PurchaseReceiver::class)->receive($purchase);
        $this->teaId = $tea->getId();

        $this->client->loginUser($waiter);
    }

    public function testAWaiterOpensATableOrdersAndSendsToTheKitchen(): void
    {
        $crawler = $this->client->request('GET', '/salle/table/5');
        $this->client->submit($crawler->selectButton('Ouvrir la table')->form());
        $crawler = $this->client->followRedirect();

        $form = $crawler->filter('form[data-dish="Thé à la menthe"]')->form();
        $form['quantity'] = '2';
        $this->client->submit($form);
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('.order-panel', '2 × Thé à la menthe');

        $this->client->submit($crawler->selectButton('Envoyer en cuisine')->form());
        $this->client->followRedirect();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $order = $entityManager->getRepository(CustomerOrder::class)->findOpenForTable(5);
        self::assertSame(OrderItemStatus::Pending, $order->getItems()->first()->getStatus());
        // 2 thés × 5 g = 10 g consommés sur 1000 g (D3).
        self::assertEqualsWithDelta(990.0, $entityManager->find(Ingredient::class, $this->teaId)->getStockQuantity(), 0.000001);
    }

    public function testAnUnavailableDishCannotBeAdded(): void
    {
        $crawler = $this->client->request('GET', '/salle/table/6');
        $this->client->submit($crawler->selectButton('Ouvrir la table')->form());
        $this->client->followRedirect();

        self::assertSelectorTextContains('form[data-dish="Thé au safran"]', 'Indisponible');
        self::assertSelectorExists('form[data-dish="Thé au safran"] button[disabled]');
        self::assertSelectorNotExists('form[data-dish="Thé à la menthe"] button[disabled]');
    }

    public function testAnUnknownTableDoesNotExist(): void
    {
        $this->client->request('GET', '/salle/table/99');

        self::assertResponseStatusCodeSame(404);
    }
}
