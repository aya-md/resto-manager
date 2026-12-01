<?php

namespace App\Enum;

enum PurchaseStatus: string
{
    case Draft = 'draft';
    case Received = 'received';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Received => 'Réceptionné',
        };
    }
}
