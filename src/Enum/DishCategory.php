<?php

namespace App\Enum;

/**
 * Catégories de la carte : liste fixe (R3), un restaurant ne change pas ses services.
 */
enum DishCategory: string
{
    case Starter = 'starter';
    case Main = 'main';
    case Dessert = 'dessert';
    case Drink = 'drink';

    public function label(): string
    {
        return match ($this) {
            self::Starter => 'Entrée',
            self::Main => 'Plat',
            self::Dessert => 'Dessert',
            self::Drink => 'Boisson',
        };
    }
}
