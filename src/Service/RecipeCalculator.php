<?php

namespace App\Service;

use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Model\IngredientRequirement;

/**
 * Calculs sur les fiches techniques : besoins par ingrédient, coût et disponibilité d'un plat (D1, R2).
 */
final class RecipeCalculator
{
    private const EPSILON = 0.000001;

    public function __construct(private readonly UnitConverter $converter)
    {
    }

    /**
     * Besoins en ingrédients bruts pour un nombre de portions, préparations développées et
     * besoins additionnés par ingrédient (R2 : beurre direct + beurre de la pâte = un seul total).
     *
     * @return array<int, IngredientRequirement> indexé par ingrédient (spl_object_id)
     */
    public function requirementsFor(Dish $dish, int $portions = 1): array
    {
        $totals = [];

        foreach ($dish->getLines() as $line) {
            $ingredient = $line->getIngredient();
            if (null !== $ingredient) {
                $this->add($totals, $ingredient, $this->converter->convert($line->getQuantity(), $line->getUnit(), $ingredient->getBaseUnit()));
                continue;
            }

            // Part de la recette de base utilisée : 10 cl d'une sauce qui rend 2 l → 100 / 2000 = 5 %.
            $preparation = $line->getPreparation();
            $ratio = $this->converter->convert($line->getQuantity(), $line->getUnit(), $preparation->getYieldUnit())
                / $preparation->getYieldQuantity();

            foreach ($preparation->getLines() as $preparationLine) {
                $rawIngredient = $preparationLine->getIngredient();
                $quantity = $this->converter->convert($preparationLine->getQuantity(), $preparationLine->getUnit(), $rawIngredient->getBaseUnit());
                $this->add($totals, $rawIngredient, $ratio * $quantity);
            }
        }

        return array_map(fn (IngredientRequirement $requirement) => $requirement->times($portions), $totals);
    }

    /**
     * Additionne plusieurs listes de besoins (ex. : tous les plats d'un envoi en cuisine).
     *
     * @param array<int, IngredientRequirement> ...$lists
     *
     * @return array<int, IngredientRequirement>
     */
    public function merge(array ...$lists): array
    {
        $totals = [];
        foreach ($lists as $list) {
            foreach ($list as $requirement) {
                $this->add($totals, $requirement->ingredient, $requirement->quantity);
            }
        }

        return $totals;
    }

    /**
     * Coût d'une portion au coût moyen actuel, ou null si un ingrédient n'a pas encore de prix
     * (« marge non calculable », R1).
     */
    public function costOf(Dish $dish): ?float
    {
        $cost = 0.0;
        foreach ($this->requirementsFor($dish) as $requirement) {
            $unitCost = $requirement->ingredient->getUnitCost();
            if (null === $unitCost) {
                return null;
            }
            $cost += $requirement->quantity * $unitCost;
        }

        return $cost;
    }

    /**
     * Ingrédients dont le stock ne couvre pas les besoins.
     *
     * @param array<int, IngredientRequirement> $requirements
     *
     * @return list<Ingredient>
     */
    public function missingIngredients(array $requirements): array
    {
        $missing = [];
        foreach ($requirements as $requirement) {
            if ($requirement->quantity > $requirement->ingredient->getStockQuantity() + self::EPSILON) {
                $missing[] = $requirement->ingredient;
            }
        }

        return $missing;
    }

    /** Un plat est disponible si le stock couvre chaque ingrédient nécessaire (MODELE.md, choix 5). */
    public function isAvailable(Dish $dish, int $portions = 1): bool
    {
        return [] === $this->missingIngredients($this->requirementsFor($dish, $portions));
    }

    /** @param array<int, IngredientRequirement> $totals */
    private function add(array &$totals, Ingredient $ingredient, float $quantity): void
    {
        $key = spl_object_id($ingredient);
        $totals[$key] = isset($totals[$key]) ? $totals[$key]->plus($quantity) : new IngredientRequirement($ingredient, $quantity);
    }
}
