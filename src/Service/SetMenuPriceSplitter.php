<?php

namespace App\Service;

/**
 * Répartit le prix d'un menu entre les plats choisis, au prorata de leurs prix à la carte (Q3, R3).
 */
final class SetMenuPriceSplitter
{
    /**
     * @param list<int> $dishPricesCents prix à la carte des plats choisis, en centimes
     *
     * @return list<int> part du prix du menu pour chaque plat, dans le même ordre
     */
    public function split(int $menuPriceCents, array $dishPricesCents): array
    {
        $dishPricesCents = array_values($dishPricesCents);
        $total = array_sum($dishPricesCents);

        if ([] === $dishPricesCents || $total <= 0) {
            throw new \InvalidArgumentException('Il faut au moins un plat avec un prix pour répartir le prix du menu.');
        }

        $shares = [];
        $allocated = 0;
        $last = \count($dishPricesCents) - 1;

        foreach ($dishPricesCents as $index => $price) {
            // Le dernier plat reçoit le reliquat : la somme est exacte au centime (R3).
            $share = $index === $last
                ? $menuPriceCents - $allocated
                : (int) round($menuPriceCents * $price / $total);

            $shares[] = $share;
            $allocated += $share;
        }

        return $shares;
    }
}
