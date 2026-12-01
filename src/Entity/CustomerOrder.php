<?php

namespace App\Entity;

use App\Enum\OrderItemStatus;
use App\Enum\OrderStatus;
use App\Repository\CustomerOrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Commande d'une table, ouverte pendant tout le repas (R4). « Order » est un mot réservé en SQL (D7).
 */
#[ORM\Entity(repositoryClass: CustomerOrderRepository::class)]
class CustomerOrder
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private int $tableNumber;

    #[ORM\Column(length: 10, enumType: OrderStatus::class)]
    private OrderStatus $status = OrderStatus::Open;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $closedAt = null;

    /** Serveur qui a ouvert la commande (traçabilité, R7). */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $waiter;

    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(targetEntity: OrderItem::class, mappedBy: 'customerOrder', cascade: ['persist'], orphanRemoval: true)]
    private Collection $items;

    // La date est fournie par l'appelant (via l'horloge de Symfony) pour pouvoir dater les données de démo (R8).
    public function __construct(int $tableNumber, User $waiter, \DateTimeImmutable $createdAt)
    {
        if ($tableNumber < 1) {
            throw new \InvalidArgumentException('Le numéro de table doit être supérieur à zéro.');
        }

        $this->tableNumber = $tableNumber;
        $this->waiter = $waiter;
        $this->createdAt = $createdAt;
        $this->items = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTableNumber(): int
    {
        return $this->tableNumber;
    }

    public function getStatus(): OrderStatus
    {
        return $this->status;
    }

    public function isOpen(): bool
    {
        return OrderStatus::Open === $this->status;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getClosedAt(): ?\DateTimeImmutable
    {
        return $this->closedAt;
    }

    public function getWaiter(): User
    {
        return $this->waiter;
    }

    /** @return Collection<int, OrderItem> */
    public function getItems(): Collection
    {
        return $this->items;
    }

    /** @return list<OrderItem> */
    public function getItemsWithStatus(OrderItemStatus $status): array
    {
        return array_values($this->items->filter(fn (OrderItem $item) => $item->getStatus() === $status)->toArray());
    }

    public function addItem(OrderItem $item): static
    {
        if (!$this->isOpen()) {
            throw new \DomainException('Impossible d\'ajouter un plat à une commande clôturée.');
        }

        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setCustomerOrder($this);
        }

        return $this;
    }

    /** Une commande ne se clôture que si tous ses plats sont servis ou annulés (R4). */
    public function canBeClosed(): bool
    {
        foreach ($this->items as $item) {
            if (!$item->getStatus()->isFinal()) {
                return false;
            }
        }

        return true;
    }

    public function close(\DateTimeImmutable $closedAt): void
    {
        if (!$this->canBeClosed()) {
            throw new \DomainException('Impossible de clôturer : des plats ne sont pas encore servis ou annulés.');
        }

        $this->status = OrderStatus::Closed;
        $this->closedAt = $closedAt;
    }

    /** Montant de la table en centimes, plats annulés exclus. */
    public function getTotalCents(): int
    {
        $total = 0;
        foreach ($this->items as $item) {
            if (OrderItemStatus::Cancelled !== $item->getStatus()) {
                $total += $item->getTotalPriceCents();
            }
        }

        return $total;
    }
}
