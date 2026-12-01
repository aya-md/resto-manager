<?php

namespace App\Entity;

use App\Enum\InventoryStatus;
use App\Repository\InventoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Inventaire physique (R6). Le stock théorique de chaque ligne est figé au démarrage.
 */
#[ORM\Entity(repositoryClass: InventoryRepository::class)]
class Inventory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 10, enumType: InventoryStatus::class)]
    private InventoryStatus $status = InventoryStatus::Draft;

    #[ORM\Column]
    private \DateTimeImmutable $startedAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $validatedAt = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $createdBy;

    /** @var Collection<int, InventoryLine> */
    #[ORM\OneToMany(targetEntity: InventoryLine::class, mappedBy: 'inventory', cascade: ['persist'], orphanRemoval: true)]
    private Collection $lines;

    public function __construct(User $createdBy, \DateTimeImmutable $startedAt)
    {
        $this->createdBy = $createdBy;
        $this->startedAt = $startedAt;
        $this->lines = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatus(): InventoryStatus
    {
        return $this->status;
    }

    public function isValidated(): bool
    {
        return InventoryStatus::Validated === $this->status;
    }

    public function getStartedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getValidatedAt(): ?\DateTimeImmutable
    {
        return $this->validatedAt;
    }

    public function getCreatedBy(): User
    {
        return $this->createdBy;
    }

    /** @return Collection<int, InventoryLine> */
    public function getLines(): Collection
    {
        return $this->lines;
    }

    public function addLine(InventoryLine $line): static
    {
        $this->assertDraft();

        if (!$this->lines->contains($line)) {
            $this->lines->add($line);
            $line->setInventory($this);
        }

        return $this;
    }

    /** Les ajustements de stock sont créés par le service d'inventaire, dans la même transaction. */
    public function markValidated(\DateTimeImmutable $validatedAt): void
    {
        $this->assertDraft();
        $this->status = InventoryStatus::Validated;
        $this->validatedAt = $validatedAt;
    }

    /** Valeur totale des écarts en DH (lignes comptées et dont le coût est connu). */
    public function getTotalVarianceValue(): float
    {
        $total = 0.0;
        foreach ($this->lines as $line) {
            $total += $line->getVarianceValue() ?? 0.0;
        }

        return $total;
    }

    public function assertDraft(): void
    {
        if ($this->isValidated()) {
            throw new \DomainException('Cet inventaire est validé : il n\'est plus modifiable.');
        }
    }
}
