<?php

namespace App\Enum;

/** Motifs de perte (Q2). */
enum LossReason: string
{
    case Breakage = 'breakage';
    case Expiry = 'expiry';
    case KitchenError = 'kitchen_error';

    public function label(): string
    {
        return match ($this) {
            self::Breakage => 'Casse',
            self::Expiry => 'Péremption',
            self::KitchenError => 'Erreur en cuisine',
        };
    }
}
