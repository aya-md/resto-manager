<?php

namespace App\Service;

use App\Entity\Purchase;
use App\Entity\User;
use App\Enum\StockMovementType;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Réception d'un achat (R5) : stock, coût moyen et statut changent ensemble, ou pas du tout.
 */
final class PurchaseReceiver
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly StockLedger $ledger,
        private readonly UnitConverter $converter,
        private readonly AverageCostCalculator $costCalculator,
        private readonly ClockInterface $clock,
    ) {
    }

    public function receive(Purchase $purchase, ?User $receivedBy = null): void
    {
        // Vérification avant la transaction : en cas d'échec, Doctrine ferme l'EntityManager.
        $purchase->assertDraft();

        $this->entityManager->wrapInTransaction(function () use ($purchase, $receivedBy): void {
            $now = $this->clock->now();

            foreach ($purchase->getLines() as $line) {
                $ingredient = $line->getIngredient();
                $baseUnit = $ingredient->getBaseUnit();

                // 5 kg → 5000 g
                $quantity = $this->converter->convert($line->getQuantity(), $line->getUnit(), $baseUnit);
                // 8,50 DH le kg → 8,50 / 1000 = 0,0085 DH le g
                $unitCost = $line->getUnitPriceCents() / 100 / $this->converter->convert(1.0, $line->getUnit(), $baseUnit);

                // Le coût moyen se calcule avec le stock d'AVANT la réception.
                $ingredient->setUnitCost($this->costCalculator->afterReceipt(
                    $ingredient->getStockQuantity(),
                    $ingredient->getUnitCost(),
                    $quantity,
                    $unitCost,
                ));

                $this->ledger->record($ingredient, StockMovementType::Purchase, $quantity, $now, $receivedBy, unitCost: $unitCost);
            }

            $purchase->markReceived($now);
        });
    }
}
