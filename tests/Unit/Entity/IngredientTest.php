<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Ingredient;
use App\Enum\Unit;
use App\Exception\InsufficientStockException;
use PHPUnit\Framework\TestCase;

final class IngredientTest extends TestCase
{
    private function createIngredient(): Ingredient
    {
        return (new Ingredient())->setName('Tomate')->setBaseUnit(Unit::Gram);
    }

    public function testANewIngredientHasNoStockAndNoCost(): void
    {
        $ingredient = $this->createIngredient();

        self::assertSame(0.0, $ingredient->getStockQuantity());
        // R1 : pas de coût tant qu'aucun achat n'a été reçu.
        self::assertNull($ingredient->getUnitCost());
    }

    public function testStockIncreasesAndDecreases(): void
    {
        $ingredient = $this->createIngredient();

        $ingredient->changeStock(1000.0);
        $ingredient->changeStock(-250.0);

        self::assertEqualsWithDelta(750.0, $ingredient->getStockQuantity(), 0.000001);
    }

    public function testStockCanNeverBecomeNegative(): void
    {
        $ingredient = $this->createIngredient();
        $ingredient->changeStock(100.0);

        $this->expectException(InsufficientStockException::class);

        $ingredient->changeStock(-100.5);
    }

    public function testFloatRoundingErrorsDoNotBlockAnExactConsumption(): void
    {
        $ingredient = $this->createIngredient();
        $ingredient->changeStock(0.1);
        $ingredient->changeStock(0.2);

        // 0,1 + 0,2 vaut 0,30000000000000004 en flottant : consommer 0,3 doit fonctionner.
        $ingredient->changeStock(-0.3);

        self::assertSame(0.0, $ingredient->getStockQuantity());
    }

    public function testBaseUnitCannotChangeOnceThereIsStock(): void
    {
        $ingredient = $this->createIngredient();
        $ingredient->changeStock(500.0);

        $this->expectException(\DomainException::class);

        $ingredient->setBaseUnit(Unit::Milliliter);
    }

    public function testDetectsWhenStockIsBelowThreshold(): void
    {
        $ingredient = $this->createIngredient()->setAlertThreshold(200.0);
        $ingredient->changeStock(150.0);

        self::assertTrue($ingredient->isBelowThreshold());
    }
}
