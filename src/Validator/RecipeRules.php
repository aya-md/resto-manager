<?php

namespace App\Validator;

use App\Entity\Ingredient;
use App\Enum\Unit;

/**
 * Règles communes aux fiches techniques et aux préparations (R2), pour ne pas les écrire deux fois.
 */
final class RecipeRules
{
    /**
     * Vérifie que l'unité saisie peut être convertie vers l'unité cible (unité de base ou rendement).
     * Renvoie un message d'erreur, ou null si tout va bien (ou si une donnée manque : NotNull s'en charge).
     */
    public static function checkUnit(?Unit $unit, ?Unit $target, string $targetName): ?string
    {
        if (null === $unit || null === $target || $unit->isCompatibleWith($target)) {
            return null;
        }

        return sprintf('L\'unité « %s » ne convient pas pour « %s », qui se mesure en %s.', $unit->value, $targetName, $target->value);
    }

    /**
     * Renvoie les ingrédients présents plusieurs fois dans la liste (les valeurs nulles sont ignorées).
     *
     * @param list<Ingredient|null> $ingredients
     *
     * @return list<Ingredient>
     */
    public static function findDuplicates(array $ingredients): array
    {
        $seen = [];
        $duplicates = [];

        foreach ($ingredients as $ingredient) {
            if (null === $ingredient) {
                continue;
            }

            // Doctrine garantit qu'un même ingrédient chargé deux fois est le même objet PHP.
            $key = spl_object_id($ingredient);
            if (isset($seen[$key])) {
                $duplicates[] = $ingredient;
            }
            $seen[$key] = true;
        }

        return $duplicates;
    }
}
