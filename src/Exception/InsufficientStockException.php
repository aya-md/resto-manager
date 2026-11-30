<?php

namespace App\Exception;

use App\Entity\Ingredient;

/**
 * Levée quand une sortie de stock rendrait le stock négatif (règle Q4 : jamais de stock négatif).
 */
final class InsufficientStockException extends \DomainException
{
    public function __construct(
        public readonly Ingredient $ingredient,
        public readonly float $requested,
    ) {
        parent::__construct(sprintf(
            'Stock insuffisant pour « %s » : %s %s demandés, %s %s disponibles.',
            $ingredient->getName(),
            round($requested, 3),
            $ingredient->getBaseUnit()?->value,
            round($ingredient->getStockQuantity(), 3),
            $ingredient->getBaseUnit()?->value,
        ));
    }
}
