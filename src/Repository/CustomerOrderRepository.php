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
     * Ventes servies par plat depuis une date (tableau de bord) : quantités, chiffre d'affaires et coût réel,
     * calculé avec les coûts figés à l'envoi en cuisine (Q1). Triées de la meilleure vente à la moins bonne.
     *
     * @return list<array{dishId: int, name: string, quantity: int|string, revenueCents: int|string, cost: float|string|null}>
     */
    public function salesByDishSince(\DateTimeImmutable $since): array
    {
        return $this->getEntityManager()->createQuery(
            'SELECT d.id AS dishId, d.name AS name, SUM(i.quantity) AS quantity,
                    SUM(i.quantity * i.unitPriceCents) AS revenueCents, SUM(i.quantity * i.unitCost) AS cost
             FROM '.OrderItem::class.' i JOIN i.dish d
             WHERE i.status = :served AND i.sentAt >= :since
             GROUP BY d.id, d.name
             ORDER BY quantity DESC, d.name ASC'
        )
            ->setParameter('served', OrderItemStatus::Served->value)
            ->setParameter('since', $since)
            ->getArrayResult();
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
