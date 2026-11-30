<?php

namespace App\Service;

use App\Enum\Unit;
use App\Exception\IncompatibleUnitException;

/**
 * Convertit une quantité d'une unité vers une autre de même nature.
 * Aucune conversion masse ↔ volume : on ne connaît pas la densité des ingrédients.
 */
final class UnitConverter
{
    public function convert(float $quantity, Unit $from, Unit $to): float
    {
        if (!$from->isCompatibleWith($to)) {
            throw new IncompatibleUnitException($from, $to);
        }

        // On passe par l'unité de base : 1,5 kg → 1500 g → 1500 / 1 = 1500 g.
        return $quantity * $from->factorToBase() / $to->factorToBase();
    }
}
