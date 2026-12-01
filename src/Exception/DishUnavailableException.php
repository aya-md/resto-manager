<?php

namespace App\Exception;

use App\Entity\Ingredient;

/**
 * Levée quand le stock ne permet pas de préparer un ou plusieurs plats (règle du niveau 2).
 */
final class DishUnavailableException extends \DomainException
{
    /**
     * @param list<string>     $dishNames          plats concernés
     * @param list<Ingredient> $missingIngredients ingrédients en quantité insuffisante
     */
    public function __construct(
        public readonly array $dishNames,
        public readonly array $missingIngredients,
    ) {
        parent::__construct(sprintf(
            'Stock insuffisant pour : %s (manque : %s).',
            implode(', ', $dishNames),
            implode(', ', array_map(fn (Ingredient $ingredient) => (string) $ingredient, $missingIngredients)),
        ));
    }
}
