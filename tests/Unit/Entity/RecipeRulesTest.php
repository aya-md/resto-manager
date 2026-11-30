<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Dish;
use App\Entity\DishLine;
use App\Entity\Ingredient;
use App\Entity\Preparation;
use App\Entity\PreparationLine;
use App\Enum\DishCategory;
use App\Enum\Unit;
use PHPUnit\Framework\TestCase;

/**
 * Règles des fiches techniques et des préparations (DECISIONS.md, R2).
 */
final class RecipeRulesTest extends TestCase
{
    private function ingredient(string $name, Unit $baseUnit): Ingredient
    {
        return (new Ingredient())->setName($name)->setBaseUnit($baseUnit);
    }

    private function preparation(string $name, Unit $yieldUnit, Ingredient $ingredient): Preparation
    {
        return (new Preparation())
            ->setName($name)
            ->setYieldQuantity(2.0)
            ->setYieldUnit($yieldUnit)
            ->addLine((new PreparationLine())->setIngredient($ingredient)->setQuantity(1.0)->setUnit($ingredient->getBaseUnit()));
    }

    private function dish(): Dish
    {
        return (new Dish())->setName('Pizza margherita')->setCategory(DishCategory::Main)->setPriceCents(7500);
    }

    public function testADishLineNeedsAnIngredientOrAPreparation(): void
    {
        $line = (new DishLine())->setQuantity(1.0)->setUnit(Unit::Gram);

        self::assertCount(1, $line->getRuleViolations());
    }

    public function testADishLineCannotHaveBothAnIngredientAndAPreparation(): void
    {
        $tomato = $this->ingredient('Tomate', Unit::Gram);
        $line = (new DishLine())
            ->setIngredient($tomato)
            ->setPreparation($this->preparation('Sauce tomate', Unit::Liter, $tomato))
            ->setQuantity(1.0)
            ->setUnit(Unit::Gram);

        self::assertCount(1, $line->getRuleViolations());
    }

    public function testADishLineUnitMustMatchTheIngredient(): void
    {
        $line = (new DishLine())
            ->setIngredient($this->ingredient('Huile d\'olive', Unit::Milliliter))
            ->setQuantity(0.1)
            ->setUnit(Unit::Kilogram);

        self::assertCount(1, $line->getRuleViolations());
    }

    public function testADishLineUnitMustMatchThePreparationYield(): void
    {
        // Une sauce mesurée en litres ne peut pas être utilisée « en grammes ».
        $line = (new DishLine())
            ->setPreparation($this->preparation('Sauce tomate', Unit::Liter, $this->ingredient('Tomate', Unit::Gram)))
            ->setQuantity(100.0)
            ->setUnit(Unit::Gram);

        self::assertCount(1, $line->getRuleViolations());
    }

    public function testCompatibleUnitsAreAccepted(): void
    {
        $withIngredient = (new DishLine())
            ->setIngredient($this->ingredient('Farine', Unit::Gram))
            ->setQuantity(0.2)
            ->setUnit(Unit::Kilogram);
        $withPreparation = (new DishLine())
            ->setPreparation($this->preparation('Sauce tomate', Unit::Liter, $this->ingredient('Tomate', Unit::Gram)))
            ->setQuantity(10.0)
            ->setUnit(Unit::Centiliter);

        self::assertSame([], $withIngredient->getRuleViolations());
        self::assertSame([], $withPreparation->getRuleViolations());
    }

    public function testADishNeedsAtLeastOneLine(): void
    {
        self::assertCount(1, $this->dish()->getRuleViolations());
    }

    public function testTheSameIngredientCannotAppearTwiceDirectlyInADish(): void
    {
        $butter = $this->ingredient('Beurre', Unit::Gram);
        $dish = $this->dish()
            ->addLine((new DishLine())->setIngredient($butter)->setQuantity(10.0)->setUnit(Unit::Gram))
            ->addLine((new DishLine())->setIngredient($butter)->setQuantity(5.0)->setUnit(Unit::Gram));

        self::assertCount(1, $dish->getRuleViolations());
    }

    public function testTheSameIngredientDirectlyAndThroughAPreparationIsAllowed(): void
    {
        $butter = $this->ingredient('Beurre', Unit::Gram);
        $dish = $this->dish()
            ->addLine((new DishLine())->setIngredient($butter)->setQuantity(10.0)->setUnit(Unit::Gram))
            ->addLine((new DishLine())->setPreparation($this->preparation('Pâte brisée', Unit::Gram, $butter))->setQuantity(150.0)->setUnit(Unit::Gram));

        self::assertSame([], $dish->getRuleViolations());
    }

    public function testAPreparationNeedsAtLeastOneLine(): void
    {
        $preparation = (new Preparation())->setName('Fond de volaille')->setYieldQuantity(5.0)->setYieldUnit(Unit::Liter);

        self::assertCount(1, $preparation->getRuleViolations());
    }

    public function testAPreparationLineUnitMustMatchTheIngredient(): void
    {
        $line = (new PreparationLine())
            ->setIngredient($this->ingredient('Lait', Unit::Milliliter))
            ->setQuantity(500.0)
            ->setUnit(Unit::Gram);

        self::assertCount(1, $line->getRuleViolations());
    }
}
