<?php

namespace App\Tests\Integration;

use App\Entity\Ingredient;
use App\Entity\Purchase;
use App\Entity\PurchaseLine;
use App\Entity\StockMovement;
use App\Entity\Supplier;
use App\Enum\LossReason;
use App\Enum\StockMovementType;
use App\Enum\Unit;
use App\Exception\InsufficientStockException;
use App\Service\LossRecorder;
use App\Service\PurchaseReceiver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

/**
 * Réception des achats et déclaration des pertes, avec une vraie base (R5, Q2, Q4).
 * Chaque test s'exécute dans une transaction annulée à la fin (dama/doctrine-test-bundle).
 */
final class PurchaseAndLossTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
    }

    private function ingredient(): Ingredient
    {
        $ingredient = (new Ingredient())->setName('Tomate')->setBaseUnit(Unit::Gram);
        $this->entityManager->persist($ingredient);

        return $ingredient;
    }

    private function receive(Ingredient $ingredient, float $quantity, Unit $unit, int $unitPriceCents): Purchase
    {
        $supplier = (new Supplier())->setName('Marché de gros');
        $purchase = (new Purchase($supplier, new \DateTimeImmutable()))
            ->addLine((new PurchaseLine())->setIngredient($ingredient)->setQuantity($quantity)->setUnit($unit)->setUnitPriceCents($unitPriceCents));
        $this->entityManager->persist($supplier);
        $this->entityManager->persist($purchase);

        self::getContainer()->get(PurchaseReceiver::class)->receive($purchase);

        return $purchase;
    }

    /** @return list<StockMovement> */
    private function movementsOf(Ingredient $ingredient): array
    {
        return $this->entityManager->getRepository(StockMovement::class)->findBy(['ingredient' => $ingredient]);
    }

    public function testReceivingAPurchaseAddsStockInBaseUnitAndSetsTheCost(): void
    {
        $tomato = $this->ingredient();

        $purchase = $this->receive($tomato, 5.0, Unit::Kilogram, 850);

        self::assertTrue($purchase->isReceived());
        self::assertEqualsWithDelta(5000.0, $tomato->getStockQuantity(), 0.000001);
        // 8,50 DH le kg = 0,0085 DH le g ; c'était le premier achat, donc c'est le coût (R1).
        self::assertEqualsWithDelta(0.0085, $tomato->getUnitCost(), 0.000001);

        $movements = $this->movementsOf($tomato);
        self::assertCount(1, $movements);
        self::assertSame(StockMovementType::Purchase, $movements[0]->getType());
        self::assertEqualsWithDelta(5000.0, $movements[0]->getQuantity(), 0.000001);
    }

    public function testASecondPurchaseUpdatesTheWeightedAverageCost(): void
    {
        $tomato = $this->ingredient();

        $this->receive($tomato, 3.0, Unit::Kilogram, 800);   // 3000 g à 0,008 DH
        $this->receive($tomato, 1.0, Unit::Kilogram, 1200);  // 1000 g à 0,012 DH

        self::assertEqualsWithDelta(4000.0, $tomato->getStockQuantity(), 0.000001);
        // (3000 × 0,008 + 1000 × 0,012) / 4000 = 0,009
        self::assertEqualsWithDelta(0.009, $tomato->getUnitCost(), 0.000001);
    }

    public function testAPurchaseCannotBeReceivedTwice(): void
    {
        $purchase = $this->receive($this->ingredient(), 5.0, Unit::Kilogram, 850);

        $this->expectException(\DomainException::class);

        self::getContainer()->get(PurchaseReceiver::class)->receive($purchase);
    }

    public function testMovementsAreDatedByTheClock(): void
    {
        // L'horloge de Symfony est remplacée : c'est ce qui permettra de dater les données de démo (R8).
        self::mockTime('2026-11-20 09:30:00');
        $tomato = $this->ingredient();

        $this->receive($tomato, 1.0, Unit::Kilogram, 850);

        self::assertSame('2026-11-20 09:30', $this->movementsOf($tomato)[0]->getCreatedAt()->format('Y-m-d H:i'));
    }

    public function testALossDecreasesTheStockAndIsValuedAtTheAverageCost(): void
    {
        $tomato = $this->ingredient();
        $this->receive($tomato, 5.0, Unit::Kilogram, 850);

        $loss = self::getContainer()->get(LossRecorder::class)->record($tomato, 0.5, Unit::Kilogram, LossReason::Expiry);

        self::assertEqualsWithDelta(4500.0, $tomato->getStockQuantity(), 0.000001);
        self::assertSame(LossReason::Expiry, $loss->getLossReason());
        // 500 g × 0,0085 DH = 4,25 DH de perte
        self::assertEqualsWithDelta(-4.25, $loss->getValue(), 0.000001);
    }

    public function testALossLargerThanTheStockIsRefusedAndChangesNothing(): void
    {
        $tomato = $this->ingredient();
        $this->receive($tomato, 1.0, Unit::Kilogram, 850);

        try {
            self::getContainer()->get(LossRecorder::class)->record($tomato, 2.0, Unit::Kilogram, LossReason::Breakage);
            self::fail('Une perte supérieure au stock aurait dû être refusée.');
        } catch (InsufficientStockException) {
        }

        self::assertEqualsWithDelta(1000.0, $tomato->getStockQuantity(), 0.000001);
        self::assertCount(1, $this->movementsOf($tomato));
    }
}
