<?php

namespace App\Tests\Unit\Service;

use App\Service\AverageCostCalculator;
use PHPUnit\Framework\TestCase;

/**
 * Coût moyen pondéré à la réception d'un achat (DECISIONS.md, Q1 et R1).
 */
final class AverageCostCalculatorTest extends TestCase
{
    private AverageCostCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new AverageCostCalculator();
    }

    public function testAveragesTheOldAndTheNewCostByQuantity(): void
    {
        // 3 kg à 0,08 DH/g + 1 kg à 0,12 DH/g = (240 + 120) / 4000 = 0,09 DH/g
        self::assertEqualsWithDelta(0.09, $this->calculator->afterReceipt(3000.0, 0.08, 1000.0, 0.12), 0.000001);
    }

    public function testWithEqualQuantitiesItIsTheSimpleAverage(): void
    {
        self::assertEqualsWithDelta(0.09, $this->calculator->afterReceipt(1000.0, 0.08, 1000.0, 0.10), 0.000001);
    }

    public function testWithAnEmptyStockTheNewCostIsThePurchasePrice(): void
    {
        // L'ancien coût ne pèse rien s'il n'y a plus de stock.
        self::assertSame(0.12, $this->calculator->afterReceipt(0.0, 0.08, 1000.0, 0.12));
    }

    public function testWithAnUnknownCostTheNewCostIsThePurchasePrice(): void
    {
        // R1 : ingrédient jamais acheté, coût vide.
        self::assertSame(0.12, $this->calculator->afterReceipt(0.0, null, 1000.0, 0.12));
    }

    public function testRefusesANonPositiveReceivedQuantity(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->calculator->afterReceipt(1000.0, 0.08, 0.0, 0.12);
    }
}
