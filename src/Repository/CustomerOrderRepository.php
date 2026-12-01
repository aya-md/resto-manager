<?php

namespace App\Repository;

use App\Entity\CustomerOrder;
use App\Entity\OrderItem;
use App\Enum\OrderItemStatus;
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

    /**
     * Commandes ouvertes, avec leurs lignes, indexées par numéro de table (écran de salle).
     *
     * @return array<int, CustomerOrder>
     */
    public function findOpenByTable(): array
    {
        $orders = $this->createQueryBuilder('o')
            ->leftJoin('o.items', 'i')->addSelect('i')
            ->andWhere('o.status = :status')
            ->setParameter('status', OrderStatus::Open->value)
            ->getQuery()
            ->getResult();

        $byTable = [];
        foreach ($orders as $order) {
            $byTable[$order->getTableNumber()] = $order;
        }

        return $byTable;
    }

    /**
     * Plats visibles en cuisine : envoyés, en préparation ou prêts, du plus ancien au plus récent.
     *
     * @return list<OrderItem>
     */
    public function findItemsForKitchen(): array
    {
        return $this->getEntityManager()->createQuery(
            'SELECT i, o, d FROM '.OrderItem::class.' i JOIN i.customerOrder o JOIN i.dish d
             WHERE i.status IN (:statuses) ORDER BY i.sentAt ASC, i.id ASC'
        )
            ->setParameter('statuses', [OrderItemStatus::Pending->value, OrderItemStatus::InProgress->value, OrderItemStatus::Ready->value])
            ->getResult();
    }
}
