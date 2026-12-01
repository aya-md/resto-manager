<?php

namespace App\Entity;

use App\Enum\Unit;
use App\Validator\RecipeRules;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Une ligne d'achat : « 5 kg de tomates à 8,50 DH le kg » (R5).
 */
#[ORM\Entity]
class PurchaseLine
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lines')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Purchase $purchase = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisissez un ingrédient.')]
    private ?Ingredient $ingredient = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Positive(message: 'La quantité doit être supérieure à zéro.')]
    private ?float $quantity = null;

    #[ORM\Column(length: 10, enumType: Unit::class)]
    #[Assert\NotNull(message: 'L\'unité est obligatoire.')]
    private ?Unit $unit = null;

    /** Prix par unité saisie, en centimes (8,50 DH le kg → 850). */
    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Positive(message: 'Le prix doit être supérieur à zéro.')]
    private ?int $unitPriceCents = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPurchase(): ?Purchase
    {
        return $this->purchase;
    }

    public function setPurchase(?Purchase $purchase): static
    {
        $this->purchase = $purchase;

        return $this;
    }

    public function getIngredient(): ?Ingredient
    {
        return $this->ingredient;
    }

    public function setIngredient(Ingredient $ingredient): static
    {
        $this->purchase?->assertDraft();
        $this->ingredient = $ingredient;

        return $this;
    }

    public function getQuantity(): ?float
    {
        return $this->quantity;
    }

    /** Le gérant corrige ici la quantité réellement livrée avant de réceptionner (R5). */
    public function setQuantity(float $quantity): static
    {
        $this->purchase?->assertDraft();
        $this->quantity = $quantity;

        return $this;
    }

    public function getUnit(): ?Unit
    {
        return $this->unit;
    }

    public function setUnit(Unit $unit): static
    {
        $this->purchase?->assertDraft();
        $this->unit = $unit;

        return $this;
    }

    public function getUnitPriceCents(): ?int
    {
        return $this->unitPriceCents;
    }

    public function setUnitPriceCents(int $unitPriceCents): static
    {
        $this->purchase?->assertDraft();
        $this->unitPriceCents = $unitPriceCents;

        return $this;
    }

    public function getTotalCents(): int
    {
        return (int) round(($this->quantity ?? 0.0) * ($this->unitPriceCents ?? 0));
    }

    /** @return list<string> */
    public function getRuleViolations(): array
    {
        $message = RecipeRules::checkUnit($this->unit, $this->ingredient?->getBaseUnit(), (string) $this->ingredient);

        return null === $message ? [] : [$message];
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        foreach ($this->getRuleViolations() as $message) {
            $context->buildViolation($message)->atPath('unit')->addViolation();
        }
    }
}
