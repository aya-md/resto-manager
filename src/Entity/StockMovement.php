<?php

namespace App\Entity;

use App\Enum\LossReason;
use App\Enum\StockMovementType;
use App\Repository\StockMovementRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Une ligne du journal de stock (D4). Un mouvement est immuable : pas de setter.
 * Une erreur se corrige par un nouveau mouvement, jamais en modifiant l'ancien.
 */
#[ORM\Entity(repositoryClass: StockMovementRepository::class)]
class StockMovement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Ingredient $ingredient;

    #[ORM\Column(length: 20, enumType: StockMovementType::class)]
    private StockMovementType $type;

    /** Quantité signée, en unité de base : positive = entrée, négative = sortie. */
    #[ORM\Column]
    private float $quantity;

    /** Coût par unité de base au moment du mouvement, pour valoriser pertes et écarts. */
    #[ORM\Column(nullable: true)]
    private ?float $unitCost;

    #[ORM\Column(length: 20, nullable: true, enumType: LossReason::class)]
    private ?LossReason $lossReason;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $comment;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $createdBy;

    /** Ligne de commande à l'origine d'une consommation ou d'une restitution. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?OrderItem $orderItem;

    public function __construct(
        Ingredient $ingredient,
        StockMovementType $type,
        float $quantity,
        ?float $unitCost,
        \DateTimeImmutable $createdAt,
        ?User $createdBy = null,
        ?OrderItem $orderItem = null,
        ?LossReason $lossReason = null,
        ?string $comment = null,
    ) {
        $sign = $type->expectedSign();
        if (0.0 === $quantity || (null !== $sign && $sign * $quantity < 0)) {
            throw new \InvalidArgumentException(sprintf('Quantité incohérente pour un mouvement « %s ».', $type->label()));
        }

        // Q2 : une perte a toujours un motif, et seul une perte en a un.
        if ((StockMovementType::Loss === $type) !== (null !== $lossReason)) {
            throw new \InvalidArgumentException('Un motif est obligatoire pour une perte, et réservé aux pertes.');
        }

        $this->ingredient = $ingredient;
        $this->type = $type;
        $this->quantity = $quantity;
        $this->unitCost = $unitCost;
        $this->createdAt = $createdAt;
        $this->createdBy = $createdBy;
        $this->orderItem = $orderItem;
        $this->lossReason = $lossReason;
        $this->comment = $comment;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIngredient(): Ingredient
    {
        return $this->ingredient;
    }

    public function getType(): StockMovementType
    {
        return $this->type;
    }

    public function getQuantity(): float
    {
        return $this->quantity;
    }

    public function getUnitCost(): ?float
    {
        return $this->unitCost;
    }

    /** Valeur du mouvement en DH (négative pour une sortie), ou null si le coût est inconnu. */
    public function getValue(): ?float
    {
        return null === $this->unitCost ? null : $this->quantity * $this->unitCost;
    }

    public function getLossReason(): ?LossReason
    {
        return $this->lossReason;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function getOrderItem(): ?OrderItem
    {
        return $this->orderItem;
    }
}
