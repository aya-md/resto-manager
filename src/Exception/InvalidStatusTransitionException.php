<?php

namespace App\Exception;

use App\Enum\OrderItemStatus;

/**
 * Levée quand on tente un changement de statut interdit (ex. : servir un plat qui n'est pas prêt).
 */
final class InvalidStatusTransitionException extends \DomainException
{
    public function __construct(string $dishName, OrderItemStatus $from, OrderItemStatus $to)
    {
        parent::__construct(sprintf(
            'Impossible de passer « %s » de « %s » à « %s ».',
            $dishName,
            $from->label(),
            $to->label(),
        ));
    }
}
