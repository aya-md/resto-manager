<?php

namespace App\Service;

use App\Entity\Ingredient;
use App\Entity\OrderItem;
use App\Entity\StockMovement;
use App\Entity\User;
use App\Enum\LossReason;
use App\Enum\StockMovementType;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Seul point d'entrée pour faire varier un stock (D4) : chaque variation crée un mouvement.
 * Ne fait pas de flush : c'est l'appelant qui ouvre et valide la transaction.
 */
final class StockLedger
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function record(
        Ingredient $ingredient,
        StockMovementType $type,
        float $quantity,
        \DateTimeImmutable $at,
        ?User $by = null,
        ?OrderItem $orderItem = null,
        ?LossReason $lossReason = null,
        ?string $comment = null,
        ?float $unitCost = null,
    ): StockMovement {
        // Le mouvement valide ses propres règles (signe, motif) avant de toucher au stock.
        $movement = new StockMovement(
            $ingredient,
            $type,
            $quantity,
            $unitCost ?? $ingredient->getUnitCost(),
            $at,
            $by,
            $orderItem,
            $lossReason,
            $comment,
        );

        // Lève InsufficientStockException si le stock deviendrait négatif (Q4).
        $ingredient->changeStock($quantity);
        $this->entityManager->persist($movement);

        return $movement;
    }
}
