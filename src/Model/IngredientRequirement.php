<?php

namespace App\Model;

use App\Entity\Ingredient;

/**
 * Quantité d'un ingrédient brut nécessaire, en unité de base (résultat d'un calcul, pas une entité).
 */
final class IngredientRequirement
{
    public function __construct(
        public readonly Ingredient $ingredient,
        public readonly float $quantity,
    ) {
    }

    public function plus(float $quantity): self
    {
        return new self($this->ingredient, $this->quantity + $quantity);
    }

    public function times(float $factor): self
    {
        return new self($this->ingredient, $this->quantity * $factor);
    }
}
