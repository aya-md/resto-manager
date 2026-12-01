<?php

namespace App\Enum;

/**
 * Cycle de vie d'une ligne de commande (DECISIONS.md, R4 ; diagramme dans MODELE.md).
 */
enum OrderItemStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Ready = 'ready';
    case Served = 'served';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Panier',
            self::Pending => 'Envoyé en cuisine',
            self::InProgress => 'En préparation',
            self::Ready => 'Prêt',
            self::Served => 'Servi',
            self::Cancelled => 'Annulé',
        };
    }

    /**
     * Statuts atteignables depuis celui-ci : aucun retour en arrière (R4).
     *
     * @return list<self>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Draft => [self::Pending, self::Cancelled],
            self::Pending => [self::InProgress, self::Cancelled],
            self::InProgress => [self::Ready, self::Cancelled],
            self::Ready => [self::Served],
            self::Served, self::Cancelled => [],
        };
    }

    public function canBecome(self $next): bool
    {
        return \in_array($next, $this->allowedNext(), true);
    }

    /** Servi ou annulé : la ligne ne bougera plus. */
    public function isFinal(): bool
    {
        return [] === $this->allowedNext();
    }
}
