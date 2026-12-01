<?php

namespace App\Tests\Unit\Service;

use App\Entity\Dish;
use App\Entity\DishLine;
use App\Entity\Ingredient;
use App\Entity\Preparation;
use App\Entity\PreparationLine;
use App\Enum\DishCategory;
use App\Enum\Unit;
use App\Service\RecipeCalculator;
use App\Service\UnitConverter;
use PHPUnit\Framework\TestCase;

/**
 * Besoins, coût et disponibilité d'un plat (D1, R2, R1). Exemple : une pizza margherita.
 */
final class RecipeCalculatorTest extends TestCase
{
    private RecipeCalculator $calculator;
    private Ingredient $flour;
    private Ingredient $water;
    private Ingredient $mozzarella;
    private Ingredient $tomato;
    private Ingredient $oil;

    protected function setUp(): void
    {
        $this->calculator = new RecipeCalculator(new UnitConverter());

        $this->flour = $this->ingredient('Farine', Unit::Gram, 0.01);
        $this->water = $this->ingredient('Eau', Unit::Milliliter, 0.0001);
        $this->mozzarella = $this->ingredient('Mozzarella', Unit::Gram, 0.12);
        $this->tomato = $this->ingredient('Tomate', Unit::Gram, 0.0085);
        $this->oil = $this->ingredient('Huile d\'olive', Unit::Milliliter, 0.08);
    }

    private function ingredient(string $name, Unit $baseUnit, float $unitCost): Ingredient
    {
        return (new Ingredient())->setName($name)->setBaseUnit($baseUnit)->setUnitCost($unitCost);
    }

    /**
     * Pâte (rend 1000 g) : 600 g de farine, 400 ml d'eau.
     * Sauce (rend 2 l) : 1,5 kg de tomates, 50 ml d'huile.
     * Pizza : 250 g de pâte, 10 cl de sauce, 80 g de mozzarella, 5 ml d'huile.
     */
    private function pizza(): Dish
    {
        $dough = (new Preparation())->setName('Pâte à pizza')->setYieldQuantity(1000.0)->setYieldUnit(Unit::Gram)
            ->addLine((new PreparationLine())->setIngredient($this->flour)->setQuantity(600.0)->setUnit(Unit::Gram))
            ->addLine((new PreparationLine())->setIngredient($this->water)->setQuantity(400.0)->setUnit(Unit::Milliliter));
        $sauce = (new Preparation())->setName('Sauce tomate')->setYieldQuantity(2.0)->setYieldUnit(Unit::Liter)
            ->addLine((new PreparationLine())->setIngredient($this->tomato)->setQuantity(1.5)->setUnit(Unit::Kilogram))
            ->addLine((new PreparationLine())->setIngredient($this->oil)->setQuantity(50.0)->setUnit(Unit::Milliliter));

        return (new Dish())->setName('Pizza margherita')->setCategory(DishCategory::Main)->setPriceCents(7500)
            ->addLine((new DishLine())->setPreparation($dough)->setQuantity(250.0)->setUnit(Unit::Gram))
            ->addLine((new DishLine())->setPreparation($sauce)->setQuantity(10.0)->setUnit(Unit::Centiliter))
            ->addLine((new DishLine())->setIngredient($this->mozzarella)->setQuantity(80.0)->setUnit(Unit::Gram))
            ->addLine((new DishLine())->setIngredient($this->oil)->setQuantity(5.0)->setUnit(Unit::Milliliter));
    }

    /** @return array<string, float> besoins indexés par nom d'ingrédient */
    private function requirementsByName(Dish $dish, int $portions = 1): array
    {
        $byName = [];
        foreach ($this->calculator->requirementsFor($dish, $portions) as $requirement) {
            $byName[$requirement->ingredient->getName()] = $requirement->quantity;
        }

        return $byName;
    }

    public function testDevelopsPreparationsIntoRawIngredients(): void
    {
        $requirements = $this->requirementsByName($this->pizza());

        // 250 g de pâte = 25 % de la recette ; 10 cl de sauce = 5 % de la recette.
        self::assertEqualsWithDelta(150.0, $requirements['Farine'], 0.000001);
        self::assertEqualsWithDelta(100.0, $requirements['Eau'], 0.000001);
        self::assertEqualsWithDelta(75.0, $requirements['Tomate'], 0.000001);
        self::assertEqualsWithDelta(80.0, $requirements['Mozzarella'], 0.000001);
    }

    public function testAddsUpTheSameIngredientFromDifferentPaths(): void
    {
        // Huile : 5 ml en direct + 2,5 ml via la sauce = un seul besoin de 7,5 ml (R2).
        $requirements = $this->requirementsByName($this->pizza());

        self::assertCount(5, $requirements);
        self::assertEqualsWithDelta(7.5, $requirements['Huile d\'olive'], 0.000001);
    }

    public function testMultipliesByTheNumberOfPortions(): void
    {
        self::assertEqualsWithDelta(450.0, $this->requirementsByName($this->pizza(), 3)['Farine'], 0.000001);
    }

    public function testComputesTheCostOfOnePortion(): void
    {
        // 150 × 0,01 + 100 × 0,0001 + 80 × 0,12 + 75 × 0,0085 + 7,5 × 0,08 = 12,3475 DH
        self::assertEqualsWithDelta(12.3475, $this->calculator->costOf($this->pizza()), 0.000001);
    }

    public function testTheCostIsUnknownWhenAnIngredientHasNoPriceYet(): void
    {
        $dish = (new Dish())->setName('Salade')->setCategory(DishCategory::Starter)->setPriceCents(3000)
            ->addLine((new DishLine())->setIngredient((new Ingredient())->setName('Roquette')->setBaseUnit(Unit::Gram))->setQuantity(50.0)->setUnit(Unit::Gram));

        // R1 : « marge non calculable » plutôt qu'un faux 100 %.
        self::assertNull($this->calculator->costOf($dish));
    }

    public function testADishIsAvailableOnlyIfEveryIngredientIsInStock(): void
    {
        $pizza = $this->pizza();
        foreach ([$this->flour, $this->water, $this->tomato, $this->oil] as $ingredient) {
            $ingredient->changeStock(5000.0);
        }
        $this->mozzarella->changeStock(1000.0);   // c'est elle qui limite

        self::assertTrue($this->calculator->isAvailable($pizza));
        // 1000 g de mozzarella couvrent 12 pizzas (960 g), pas 13 (1040 g).
        self::assertTrue($this->calculator->isAvailable($pizza, 12));
        self::assertFalse($this->calculator->isAvailable($pizza, 13));
    }

    public function testListsTheMissingIngredients(): void
    {
        $this->oil->changeStock(5.0);   // il en faut 7,5 ml : 5 ml ne suffisent pas

        $missing = $this->calculator->missingIngredients($this->calculator->requirementsFor($this->pizza()));

        self::assertContains($this->oil, $missing);
        self::assertContains($this->flour, $missing);
    }
}
