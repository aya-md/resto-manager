<?php

namespace App\Tests\Unit\Service;

use App\Entity\Ingredient;
use App\Entity\Supplier;
use App\Enum\Unit;
use App\Service\RestockSuggester;
use PHPUnit\Framework\TestCase;

/**
 * Suggestions de réapprovisionnement (R5) : remonter à deux fois le seuil, par fournisseur.
 */
final class RestockSuggesterTest extends TestCase
{
    private function ingredient(string $name, float $stock, float $threshold, ?Supplier $supplier = null): Ingredient
    {
        $ingredient = (new Ingredient())->setName($name)->setBaseUnit(Unit::Gram)->setAlertThreshold($threshold)->setSupplier($supplier);
        if ($stock > 0) {
            $ingredient->changeStock($stock);
        }

        return $ingredient;
    }

    public function testSuggestsReachingTwiceTheThreshold(): void
    {
        $suggestions = (new RestockSuggester())->suggest([$this->ingredient('Menthe', 150.0, 200.0)]);

        // 2 × 200 − 150 = 250 g à commander
        self::assertEqualsWithDelta(250.0, $suggestions['Sans fournisseur par défaut'][0]->quantity, 0.000001);
    }

    public function testAnIngredientExactlyAtItsThresholdIsSuggested(): void
    {
        $suggestions = (new RestockSuggester())->suggest([$this->ingredient('Menthe', 200.0, 200.0)]);

        self::assertCount(1, $suggestions['Sans fournisseur par défaut']);
    }

    public function testAnIngredientAboveItsThresholdIsNotSuggested(): void
    {
        self::assertSame([], (new RestockSuggester())->suggest([$this->ingredient('Tomate', 5000.0, 3000.0)]));
    }

    public function testAnIngredientWithoutThresholdIsIgnored(): void
    {
        self::assertSame([], (new RestockSuggester())->suggest([$this->ingredient('Riz', 0.0, 0.0)]));
    }

    public function testSuggestionsAreGroupedBySupplier(): void
    {
        $market = (new Supplier())->setName('Marché de gros');
        $butcher = (new Supplier())->setName('Boucherie Atlas');

        $suggestions = (new RestockSuggester())->suggest([
            $this->ingredient('Menthe', 0.0, 200.0, $market),
            $this->ingredient('Agneau', 500.0, 1000.0, $butcher),
            $this->ingredient('Citron', 2.0, 15.0, $market),
        ]);

        self::assertSame(['Boucherie Atlas', 'Marché de gros'], array_keys($suggestions));
        self::assertCount(2, $suggestions['Marché de gros']);
        self::assertSame('Citron', $suggestions['Marché de gros'][0]->ingredient->getName());
    }

    public function testQuantitiesAreDisplayedInAReadableUnit(): void
    {
        $suggestions = (new RestockSuggester())->suggest([$this->ingredient('Tomate', 500.0, 3000.0)]);

        self::assertSame('5,50 kg', $suggestions['Sans fournisseur par défaut'][0]->getDisplayQuantity());
    }
}
