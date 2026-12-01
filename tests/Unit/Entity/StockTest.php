<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Ingredient;
use App\Entity\Inventory;
use App\Entity\InventoryLine;
use App\Entity\Purchase;
use App\Entity\PurchaseLine;
use App\Entity\StockMovement;
use App\Entity\Supplier;
use App\Entity\User;
use App\Enum\LossReason;
use App\Enum\StockMovementType;
use App\Enum\Unit;
use PHPUnit\Framework\TestCase;

/**
 * Mouvements de stock, achats et inventaires (DECISIONS.md, Q2, D4, R5, R6).
 */
final class StockTest extends TestCase
{
    private function tomato(): Ingredient
    {
        return (new Ingredient())->setName('Tomate')->setBaseUnit(Unit::Gram)->setUnitCost(0.085);
    }

    private function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-12-01 10:00');
    }

    private function purchase(): Purchase
    {
        return (new Purchase((new Supplier())->setName('Marché de gros'), $this->now()))
            ->addLine((new PurchaseLine())->setIngredient($this->tomato())->setQuantity(5.0)->setUnit(Unit::Kilogram)->setUnitPriceCents(850));
    }

    private function inventoryLine(float $theoretical, ?float $counted): InventoryLine
    {
        $inventory = new Inventory((new User())->setEmail('gerant@resto.test')->setFullName('Samira'), $this->now());
        $line = new InventoryLine($this->tomato(), $theoretical);
        $inventory->addLine($line);
        $line->setCountedQty($counted);

        return $line;
    }

    public function testAConsumptionMustBeAnOutgoingQuantity(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new StockMovement($this->tomato(), StockMovementType::Consumption, 200.0, 0.085, $this->now());
    }

    public function testALossRequiresAReason(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new StockMovement($this->tomato(), StockMovementType::Loss, -200.0, 0.085, $this->now());
    }

    public function testOnlyALossCanHaveAReason(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new StockMovement($this->tomato(), StockMovementType::Consumption, -200.0, 0.085, $this->now(), lossReason: LossReason::Breakage);
    }

    public function testAMovementIsValuedAtItsUnitCost(): void
    {
        $loss = new StockMovement($this->tomato(), StockMovementType::Loss, -200.0, 0.085, $this->now(), lossReason: LossReason::Expiry);

        self::assertEqualsWithDelta(-17.0, $loss->getValue(), 0.000001);
    }

    public function testAPurchaseTotalAddsUpItsLines(): void
    {
        $purchase = $this->purchase()
            ->addLine((new PurchaseLine())->setIngredient($this->tomato())->setQuantity(2.0)->setUnit(Unit::Piece)->setUnitPriceCents(1200));

        // 5 kg × 8,50 DH + 2 × 12,00 DH = 66,50 DH
        self::assertSame(6650, $purchase->getTotalCents());
    }

    public function testAnEmptyPurchaseCannotBeReceived(): void
    {
        $purchase = new Purchase((new Supplier())->setName('Boucherie'), $this->now());

        $this->expectException(\DomainException::class);

        $purchase->markReceived($this->now());
    }

    public function testAReceivedPurchaseCannotBeChanged(): void
    {
        $purchase = $this->purchase();
        $purchase->markReceived($this->now());

        $this->expectException(\DomainException::class);

        $purchase->getLines()->first()->setQuantity(10.0);
    }

    public function testAPurchaseCannotBeReceivedTwice(): void
    {
        $purchase = $this->purchase();
        $purchase->markReceived($this->now());

        $this->expectException(\DomainException::class);

        $purchase->markReceived($this->now());
    }

    public function testAPurchaseLineUnitMustMatchTheIngredient(): void
    {
        $line = (new PurchaseLine())->setIngredient($this->tomato())->setQuantity(5.0)->setUnit(Unit::Liter)->setUnitPriceCents(850);

        self::assertCount(1, $line->getRuleViolations());
    }

    public function testAnInventoryLineComputesItsVariance(): void
    {
        $line = $this->inventoryLine(1000.0, 950.0);

        self::assertEqualsWithDelta(-50.0, $line->getVariance(), 0.000001);
        self::assertEqualsWithDelta(-5.0, $line->getVariancePercent(), 0.000001);
        self::assertEqualsWithDelta(-4.25, $line->getVarianceValue(), 0.000001);
        // 5 % tout juste : pas au-delà du seuil.
        self::assertFalse($line->isSignificant());
    }

    public function testAVarianceAboveFivePercentIsSignificant(): void
    {
        self::assertTrue($this->inventoryLine(1000.0, 900.0)->isSignificant());
    }

    public function testAnUncountedLineHasNoVariance(): void
    {
        $line = $this->inventoryLine(1000.0, null);

        self::assertNull($line->getVariance());
        self::assertFalse($line->isSignificant());
    }

    public function testAValidatedInventoryCannotBeChanged(): void
    {
        $line = $this->inventoryLine(1000.0, 950.0);
        $line->getInventory()->markValidated($this->now());

        $this->expectException(\DomainException::class);

        $line->setCountedQty(900.0);
    }
}
