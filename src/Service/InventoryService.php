<?php

namespace App\Service;

use App\Entity\Inventory;
use App\Entity\InventoryLine;
use App\Entity\User;
use App\Enum\StockMovementType;
use App\Repository\IngredientRepository;
use App\Repository\StockMovementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Inventaire physique avec calcul des écarts (R6).
 */
final class InventoryService
{
    private const EPSILON = 0.000001;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly IngredientRepository $ingredients,
        private readonly StockMovementRepository $movements,
        private readonly StockLedger $ledger,
        private readonly ClockInterface $clock,
    ) {
    }

    /** Démarre un inventaire : une ligne par ingrédient, stock théorique figé maintenant. */
    public function start(User $startedBy): Inventory
    {
        $inventory = new Inventory($startedBy, $this->clock->now());

        foreach ($this->ingredients->findBy([], ['name' => 'ASC']) as $ingredient) {
            $inventory->addLine(new InventoryLine($ingredient, $ingredient->getStockQuantity()));
        }

        $this->entityManager->persist($inventory);
        $this->entityManager->flush();

        return $inventory;
    }

    /**
     * Valide l'inventaire : un ajustement de stock par ligne comptée qui présente un écart.
     * Les lignes non comptées ne changent rien (R6).
     */
    public function validate(Inventory $inventory, ?User $validatedBy = null): void
    {
        // Toutes les vérifications avant la transaction : l'écran peut afficher l'erreur.
        $inventory->assertDraft();

        $countedLines = array_values(array_filter(
            $inventory->getLines()->toArray(),
            fn (InventoryLine $line) => $line->isCounted(),
        ));

        // R6 : si le stock d'un ingrédient compté a bougé depuis le démarrage, l'écart serait faux.
        $countedIngredients = array_map(fn (InventoryLine $line) => $line->getIngredient(), $countedLines);
        if ($this->movements->countForIngredientsSince($countedIngredients, $inventory->getStartedAt()) > 0) {
            throw new \DomainException('Le stock a changé pendant l\'inventaire : les écarts seraient faux. Démarrez un nouvel inventaire.');
        }

        // R6 et R1 : un excédent sur un ingrédient jamais acheté ferait entrer du stock sans coût.
        foreach ($countedLines as $line) {
            if ($line->getVariance() > self::EPSILON && null === $line->getIngredient()->getUnitCost()) {
                throw new \DomainException(sprintf('Enregistrez d\'abord un achat pour « %s » avant de déclarer un excédent.', $line->getIngredient()));
            }
        }

        $this->entityManager->wrapInTransaction(function () use ($inventory, $countedLines, $validatedBy): void {
            $now = $this->clock->now();

            foreach ($countedLines as $line) {
                $variance = $line->getVariance();
                if (abs($variance) > self::EPSILON) {
                    // Valorisé au coût moyen actuel, sans le modifier (R6).
                    $this->ledger->record($line->getIngredient(), StockMovementType::Adjustment, $variance, $now, $validatedBy);
                }
            }

            $inventory->markValidated($now);
        });
    }
}
