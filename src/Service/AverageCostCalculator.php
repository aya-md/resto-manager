<?php

namespace App\Service;

/**
 * Calcule le coût moyen pondéré d'un ingrédient après une réception d'achat (Q1, R1).
 * Tous les montants sont en DH par unité de base (g, ml ou pièce).
 */
final class AverageCostCalculator
{
    private const EPSILON = 0.000001;

    public function afterReceipt(float $stockBefore, ?float $costBefore, float $receivedQuantity, float $receivedUnitCost): float
    {
        if ($receivedQuantity <= 0) {
            throw new \InvalidArgumentException('La quantité reçue doit être supérieure à zéro.');
        }

        // Stock vide ou coût inconnu (jamais acheté) : le nouveau coût est le prix d'achat (R1).
        if ($stockBefore < self::EPSILON || null === $costBefore) {
            return $receivedUnitCost;
        }

        return ($stockBefore * $costBefore + $receivedQuantity * $receivedUnitCost) / ($stockBefore + $receivedQuantity);
    }
}
