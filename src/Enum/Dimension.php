<?php

namespace App\Enum;

/**
 * Nature d'une grandeur : deux unités ne sont convertibles que si elles ont la même nature.
 */
enum Dimension: string
{
    case Mass = 'mass';
    case Volume = 'volume';
    case Count = 'count';
}
