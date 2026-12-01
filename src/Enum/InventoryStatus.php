<?php

namespace App\Enum;

enum InventoryStatus: string
{
    case Draft = 'draft';
    case Validated = 'validated';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'En cours',
            self::Validated => 'Validé',
        };
    }
}
