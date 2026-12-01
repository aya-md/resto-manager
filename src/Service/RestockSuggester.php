<?php

namespace App\Service;

use App\Entity\Ingredient;
use App\Model\RestockSuggestion;

/**
 * Suggestions de réapprovisionnement (R5) : tout ingrédient dont le stock est inférieur ou égal
 * à son seuil est proposé, pour remonter à deux fois le seuil. Regroupées par fournisseur.
 */
final class RestockSuggester
{
    public const TARGET_FACTOR = 2.0;

    /**
     * @param iterable<Ingredient> $ingredients
     *
     * @return array<string, list<RestockSuggestion>> fournisseur => suggestions, triés par nom
     */
    public function suggest(iterable $ingredients): array
    {
        $bySupplier = [];

        foreach ($ingredients as $ingredient) {
            $threshold = $ingredient->getAlertThreshold();
            if ($threshold <= 0 || !$ingredient->isBelowThreshold()) {
                continue;
            }

            $quantity = self::TARGET_FACTOR * $threshold - $ingredient->getStockQuantity();
            $supplier = $ingredient->getSupplier()?->getName() ?? 'Sans fournisseur par défaut';
            $bySupplier[$supplier][] = new RestockSuggestion($ingredient, $quantity);
        }

        ksort($bySupplier);
        foreach ($bySupplier as &$suggestions) {
            usort($suggestions, fn (RestockSuggestion $a, RestockSuggestion $b) => strcmp((string) $a->ingredient->getName(), (string) $b->ingredient->getName()));
        }

        return $bySupplier;
    }
}
