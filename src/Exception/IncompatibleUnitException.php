<?php

namespace App\Exception;

use App\Enum\Unit;

/**
 * Levée quand on tente de convertir deux unités de natures différentes (ex. : kg vers ml).
 */
final class IncompatibleUnitException extends \DomainException
{
    public function __construct(
        public readonly Unit $from,
        public readonly Unit $to,
    ) {
        parent::__construct(sprintf(
            'Impossible de convertir des « %s » en « %s » : ces unités ne mesurent pas la même chose.',
            $from->value,
            $to->value,
        ));
    }
}
