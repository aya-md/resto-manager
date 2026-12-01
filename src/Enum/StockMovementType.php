<?php

namespace App\Enum;

/**
 * Types de mouvements du journal de stock (D4).
 */
enum StockMovementType: string
{
    case Purchase = 'purchase';
    case Consumption = 'consumption';
    case Loss = 'loss';
    case Adjustment = 'adjustment';
    case Cancellation = 'cancellation';

    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'Achat reçu',
            self::Consumption => 'Consommation',
            self::Loss => 'Perte',
            self::Adjustment => 'Ajustement d\'inventaire',
            self::Cancellation => 'Annulation (restitution)',
        };
    }

    /** Signe attendu de la quantité : +1 (entrée), -1 (sortie), ou null si les deux sont possibles. */
    public function expectedSign(): ?int
    {
        return match ($this) {
            self::Purchase, self::Cancellation => 1,
            self::Consumption, self::Loss => -1,
            self::Adjustment => null,
        };
    }
}
