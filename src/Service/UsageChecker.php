<?php

namespace App\Service;

use Doctrine\DBAL\Connection;

/**
 * Indique si un élément est référencé ailleurs, pour ne proposer « Supprimer » que lorsque
 * la suppression est possible (R1). La clé étrangère reste la garantie en base.
 */
final class UsageChecker
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function isIngredientUsed(int $id): bool
    {
        return $this->isReferenced(['dish_line', 'preparation_line', 'purchase_line', 'stock_movement', 'inventory_line'], 'ingredient_id', $id);
    }

    public function isPreparationUsed(int $id): bool
    {
        return $this->isReferenced(['dish_line'], 'preparation_id', $id);
    }

    public function isDishUsed(int $id): bool
    {
        return $this->isReferenced(['order_item'], 'dish_id', $id);
    }

    public function isSupplierUsed(int $id): bool
    {
        return $this->isReferenced(['purchase'], 'supplier_id', $id);
    }

    /** @param list<string> $tables noms de tables fixés dans le code (aucune saisie utilisateur) */
    private function isReferenced(array $tables, string $column, int $id): bool
    {
        foreach ($tables as $table) {
            if (false !== $this->connection->fetchOne(sprintf('SELECT 1 FROM %s WHERE %s = ? LIMIT 1', $table, $column), [$id])) {
                return true;
            }
        }

        return false;
    }
}
