<?php

namespace App\Entity;

use App\Enum\OrderItemStatus;
use App\Exception\InvalidStatusTransitionException;
use Doctrine\ORM\Mapping as ORM;

/**
 * Une ligne de commande : un plat, sa quantité et son statut en cuisine (R4).
 */
#[ORM\Entity]
class OrderItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?CustomerOrder $customerOrder = null;

    // Pas de onDelete : un plat déjà commandé ne peut pas être supprimé (historique des marges).
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Dish $dish;

    /** Renseigné si le plat a été choisi dans un menu (Q3). */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?SetMenu $setMenu = null;

    #[ORM\Column]
    private int $quantity;

    #[ORM\Column(length: 20, enumType: OrderItemStatus::class)]
    private OrderItemStatus $status = OrderItemStatus::Draft;

    /** Prix unitaire figé à l'ajout : prix à la carte, ou part du prix du menu (Q3). */
    #[ORM\Column]
    private int $unitPriceCents;

    /** Coût unitaire figé à l'envoi en cuisine (Q1). Vide tant que le plat est dans le panier. */
    #[ORM\Column(nullable: true)]
    private ?float $unitCost = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $sentAt = null;

    public function __construct(Dish $dish, int $quantity, int $unitPriceCents, ?SetMenu $setMenu = null)
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('La quantité doit être d\'au moins 1.');
        }

        $this->dish = $dish;
        $this->quantity = $quantity;
        $this->unitPriceCents = $unitPriceCents;
        $this->setMenu = $setMenu;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCustomerOrder(): ?CustomerOrder
    {
        return $this->customerOrder;
    }

    public function setCustomerOrder(?CustomerOrder $customerOrder): static
    {
        $this->customerOrder = $customerOrder;

        return $this;
    }

    public function getDish(): Dish
    {
        return $this->dish;
    }

    public function getSetMenu(): ?SetMenu
    {
        return $this->setMenu;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getStatus(): OrderItemStatus
    {
        return $this->status;
    }

    public function getUnitPriceCents(): int
    {
        return $this->unitPriceCents;
    }

    public function getTotalPriceCents(): int
    {
        return $this->quantity * $this->unitPriceCents;
    }

    public function getUnitCost(): ?float
    {
        return $this->unitCost;
    }

    public function getSentAt(): ?\DateTimeImmutable
    {
        return $this->sentAt;
    }

    /**
     * Envoi en cuisine : seul moyen de passer en « pending », car il faut figer le coût (Q1, D3).
     * Le décrément du stock est fait par le service de commande, dans la même transaction.
     */
    public function markSent(float $unitCost, \DateTimeImmutable $sentAt): void
    {
        $this->assertCanBecome(OrderItemStatus::Pending);

        $this->status = OrderItemStatus::Pending;
        $this->unitCost = $unitCost;
        $this->sentAt = $sentAt;
    }

    /** Changements de statut après l'envoi : en préparation, prêt, servi, annulé. */
    public function changeStatus(OrderItemStatus $next): void
    {
        if (OrderItemStatus::Pending === $next) {
            throw new \LogicException('Utiliser markSent() pour envoyer un plat en cuisine.');
        }

        $this->assertCanBecome($next);
        $this->status = $next;
    }

    private function assertCanBecome(OrderItemStatus $next): void
    {
        if (!$this->status->canBecome($next)) {
            throw new InvalidStatusTransitionException((string) $this->dish, $this->status, $next);
        }
    }
}
