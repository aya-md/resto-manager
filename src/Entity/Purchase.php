<?php

namespace App\Entity;

use App\Enum\PurchaseStatus;
use App\Repository\PurchaseRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Achat auprès d'un fournisseur. Une fois réceptionné, il n'est plus modifiable (R5).
 */
#[ORM\Entity(repositoryClass: PurchaseRepository::class)]
class Purchase
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Pas de onDelete : un fournisseur qui a des achats ne peut pas être supprimé (R10).
    // Vide seulement le temps de remplir le formulaire de création du back-office.
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisissez un fournisseur.')]
    private ?Supplier $supplier;

    #[ORM\Column(length: 10, enumType: PurchaseStatus::class)]
    private PurchaseStatus $status = PurchaseStatus::Draft;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $receivedAt = null;

    /** @var Collection<int, PurchaseLine> */
    #[ORM\OneToMany(targetEntity: PurchaseLine::class, mappedBy: 'purchase', cascade: ['persist'], orphanRemoval: true)]
    #[Assert\Valid]
    #[Assert\Count(min: 1, minMessage: 'Un achat doit contenir au moins une ligne.')]
    private Collection $lines;

    public function __construct(?Supplier $supplier, \DateTimeImmutable $createdAt)
    {
        $this->supplier = $supplier;
        $this->createdAt = $createdAt;
        $this->lines = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSupplier(): ?Supplier
    {
        return $this->supplier;
    }

    public function setSupplier(Supplier $supplier): static
    {
        $this->assertDraft();
        $this->supplier = $supplier;

        return $this;
    }

    public function getStatus(): PurchaseStatus
    {
        return $this->status;
    }

    public function isReceived(): bool
    {
        return PurchaseStatus::Received === $this->status;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getReceivedAt(): ?\DateTimeImmutable
    {
        return $this->receivedAt;
    }

    /** @return Collection<int, PurchaseLine> */
    public function getLines(): Collection
    {
        return $this->lines;
    }

    public function addLine(PurchaseLine $line): static
    {
        $this->assertDraft();

        if (!$this->lines->contains($line)) {
            $this->lines->add($line);
            $line->setPurchase($this);
        }

        return $this;
    }

    public function removeLine(PurchaseLine $line): static
    {
        $this->assertDraft();
        $this->lines->removeElement($line);

        return $this;
    }

    /**
     * Passe l'achat à « réceptionné ». Les mouvements de stock et le coût moyen
     * sont gérés par le service de réception, dans la même transaction.
     */
    public function markReceived(\DateTimeImmutable $receivedAt): void
    {
        $this->assertDraft();

        if ($this->lines->isEmpty()) {
            throw new \DomainException('Impossible de réceptionner un achat sans ligne.');
        }

        $this->status = PurchaseStatus::Received;
        $this->receivedAt = $receivedAt;
    }

    public function getTotalCents(): int
    {
        $total = 0;
        foreach ($this->lines as $line) {
            $total += $line->getTotalCents();
        }

        return $total;
    }

    public function assertDraft(): void
    {
        if ($this->isReceived()) {
            throw new \DomainException('Cet achat est réceptionné : il n\'est plus modifiable.');
        }
    }

    public function __toString(): string
    {
        return sprintf('Achat n° %d — %s', $this->id ?? 0, $this->supplier ?? 'fournisseur à choisir');
    }
}
