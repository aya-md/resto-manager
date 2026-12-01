<?php

namespace App\Service;

use App\Entity\Ingredient;
use App\Entity\StockMovement;
use App\Entity\User;
use App\Enum\LossReason;
use App\Enum\StockMovementType;
use App\Enum\Unit;
use App\Exception\InsufficientStockException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Déclaration d'une perte : casse, péremption ou erreur en cuisine (Q2, R6).
 */
final class LossRecorder
{
    private const EPSILON = 0.000001;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly StockLedger $ledger,
        private readonly UnitConverter $converter,
        private readonly ClockInterface $clock,
    ) {
    }

    public function record(
        Ingredient $ingredient,
        float $quantity,
        Unit $unit,
        LossReason $reason,
        ?User $declaredBy = null,
        ?string $comment = null,
    ): StockMovement {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('La quantité perdue doit être supérieure à zéro.');
        }

        $baseQuantity = $this->converter->convert($quantity, $unit, $ingredient->getBaseUnit());

        // Q4 : une perte supérieure au stock est refusée. Vérifié avant la transaction
        // pour que l'écran puisse afficher l'erreur (Doctrine ferme l'EntityManager après un échec).
        if ($baseQuantity > $ingredient->getStockQuantity() + self::EPSILON) {
            throw new InsufficientStockException($ingredient, $baseQuantity);
        }

        return $this->entityManager->wrapInTransaction(fn (): StockMovement => $this->ledger->record(
            $ingredient,
            StockMovementType::Loss,
            -$baseQuantity,
            $this->clock->now(),
            $declaredBy,
            lossReason: $reason,
            comment: $comment,
        ));
    }
}
