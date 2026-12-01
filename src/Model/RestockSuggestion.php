<?php

namespace App\Model;

use App\Entity\Ingredient;

/**
 * Quantité à commander pour un ingrédient sous son seuil, en unité de base (R5).
 */
final class RestockSuggestion
{
    public function __construct(
        public readonly Ingredient $ingredient,
        public readonly float $quantity,
    ) {
    }

    /** Quantité lisible : 2500 g → « 2,5 kg », 750 ml → « 750 ml », 12 pièces → « 12 pièce ». */
    public function getDisplayQuantity(): string
    {
        $unit = $this->ingredient->getBaseUnit()?->value;
        if (\in_array($unit, ['g', 'ml'], true) && $this->quantity >= 1000) {
            return sprintf('%s %s', number_format($this->quantity / 1000, 2, ',', ' '), 'g' === $unit ? 'kg' : 'l');
        }

        return sprintf('%s %s', number_format(ceil($this->quantity), 0, ',', ' '), $this->ingredient->getBaseUnit()?->label());
    }
}
