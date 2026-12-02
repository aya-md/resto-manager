<?php

namespace App\Tests\Functional;

use App\Entity\Ingredient;
use App\Entity\Purchase;
use App\Entity\PurchaseLine;
use App\Entity\Supplier;
use App\Entity\User;
use App\Enum\LossReason;
use App\Enum\Unit;
use App\Service\LossRecorder;
use App\Service\PurchaseReceiver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;

/**
 * Écran d'inventaire (R6) : le gérant démarre, compte et valide ; le stock est ajusté.
 */
final class InventoryScreenTest extends WebTestCase
{
    private KernelBrowser $client;
    private User $manager;
    private int $tomatoId;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);

        $this->manager = (new User())->setEmail('gerant@test.local')->setFullName('Samira')->setRoles([User::ROLE_MANAGER])->setPassword('inutile-ici');
        $tomato = (new Ingredient())->setName('Tomate')->setBaseUnit(Unit::Gram);
        $supplier = (new Supplier())->setName('Marché de gros');
        $purchase = (new Purchase($supplier, new \DateTimeImmutable('-1 hour')))
            ->addLine((new PurchaseLine())->setIngredient($tomato)->setQuantity(5.0)->setUnit(Unit::Kilogram)->setUnitPriceCents(850));
        foreach ([$this->manager, $tomato, $supplier, $purchase] as $entity) {
            $entityManager->persist($entity);
        }

        // Achat reçu une heure avant l'inventaire : sinon il compterait comme un mouvement pendant le comptage (R6).
        Clock::set(new MockClock('-1 hour'));
        $container->get(PurchaseReceiver::class)->receive($purchase);
        Clock::set(new NativeClock());
        $this->tomatoId = $tomato->getId();

        $this->client->loginUser($this->manager);
    }

    /** Démarre un inventaire depuis l'écran et saisit la quantité comptée de tomates. */
    private function startAndCount(string $countedTomatoes): \Symfony\Component\DomCrawler\Form
    {
        $crawler = $this->client->request('GET', '/inventaires');
        $this->client->submit($crawler->selectButton('Démarrer un inventaire')->form());
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('tr[data-ingredient="Tomate"]', '5 000,0 g');

        $form = $crawler->selectButton('Valider l\'inventaire')->form();
        $form[$crawler->filter('tr[data-ingredient="Tomate"] input')->attr('name')] = $countedTomatoes;

        return $form;
    }

    public function testTheManagerCountsAndValidatesAnInventory(): void
    {
        $this->client->submit($this->startAndCount('4500'));
        $this->client->followRedirect();

        self::assertSelectorTextContains('.flash-success', 'Inventaire validé');
        // 500 g manquants : ajustement de −500 g, valorisé à 8,50 DH/kg = −4,25 DH.
        self::assertSelectorTextContains('tr[data-ingredient="Tomate"]', '-4,25 DH');
        $tomato = static::getContainer()->get(EntityManagerInterface::class)->find(Ingredient::class, $this->tomatoId);
        self::assertEqualsWithDelta(4500.0, $tomato->getStockQuantity(), 0.000001);
    }

    public function testValidationIsRefusedWhenTheStockMovedDuringTheCount(): void
    {
        $form = $this->startAndCount('4500');

        // Une perte déclarée pendant le comptage rend l'écart faux (R6).
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        static::getContainer()->get(LossRecorder::class)->record($entityManager->find(Ingredient::class, $this->tomatoId), 100.0, Unit::Gram, LossReason::Breakage);

        $this->client->submit($form);
        $this->client->followRedirect();

        self::assertSelectorTextContains('.flash-danger', 'Le stock a changé pendant l\'inventaire');
        self::assertEqualsWithDelta(4900.0, $entityManager->find(Ingredient::class, $this->tomatoId)->getStockQuantity(), 0.000001);
    }

    public function testAWaiterCannotOpenTheInventories(): void
    {
        $waiter = (new User())->setEmail('serveur@test.local')->setFullName('Karim')->setRoles([User::ROLE_WAITER])->setPassword('inutile-ici');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($waiter);
        $entityManager->flush();
        $this->client->loginUser($waiter);

        $this->client->request('GET', '/inventaires');

        self::assertResponseStatusCodeSame(403);
    }
}
