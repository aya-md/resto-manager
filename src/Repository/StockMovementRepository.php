<?php

namespace App\Repository;

use App\Entity\Ingredient;
use App\Entity\StockMovement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<StockMovement>
 */
class StockMovementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StockMovement::class);
    }

    /**
     * Nombre de mouvements sur ces ingrédients depuis une date (R6 : le stock a-t-il bougé pendant l'inventaire ?).
     *
     * @param list<Ingredient> $ingredients
     */
    public function countForIngredientsSince(array $ingredients, \DateTimeImmutable $since): int
    {
        if ([] === $ingredients) {
            return 0;
        }

        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->andWhere('m.ingredient IN (:ingredients)')
            ->andWhere('m.createdAt >= :since')
            ->setParameter('ingredients', $ingredients)
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
