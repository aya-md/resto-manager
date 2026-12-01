<?php

namespace App\Repository;

use App\Entity\Dish;
use App\Enum\DishCategory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Dish>
 */
class DishRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Dish::class);
    }

    /**
     * Plats à la carte, regroupés par catégorie dans l'ordre de la carte (entrées, plats, desserts, boissons).
     *
     * @return array<string, array{category: DishCategory, dishes: list<Dish>}>
     */
    public function findActiveByCategory(): array
    {
        $groups = [];
        foreach (DishCategory::cases() as $category) {
            $groups[$category->value] = ['category' => $category, 'dishes' => []];
        }

        foreach ($this->findBy(['active' => true], ['name' => 'ASC']) as $dish) {
            $groups[$dish->getCategory()->value]['dishes'][] = $dish;
        }

        return array_filter($groups, fn (array $group) => [] !== $group['dishes']);
    }
}
