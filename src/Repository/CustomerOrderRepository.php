<?php

namespace App\Repository;

use App\Entity\CustomerOrder;
use App\Enum\OrderStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CustomerOrder>
 */
class CustomerOrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CustomerOrder::class);
    }

    /** Commande ouverte d'une table, s'il y en a une (R4 : une seule à la fois). */
    public function findOpenForTable(int $tableNumber): ?CustomerOrder
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.tableNumber = :table')
            ->andWhere('o.status = :status')
            ->setParameter('table', $tableNumber)
            ->setParameter('status', OrderStatus::Open->value)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
