<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Une ligne d'inventaire : stock attendu (figé au démarrage) et stock compté (R6).
 */
#[ORM\Entity]
class InventoryLine
{
    /** Au-delà de 5 % d'écart, la ligne est mise en évidence (R6). */
    public const SIGNIFICANT_VARIANCE_PERCENT = 5.0;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lines')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Inventory $inventory = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Ingredient $ingredient;

    /** Stock théorique en unité de base, figé au démarrage de l'inventaire. */
    #[ORM\Column]
    private float $theoreticalQty;

    /** Stock compté en unité de base ; vide = non compté, aucun ajustement (R6). */
    #[ORM\Column(nullable: true)]
    private ?float $countedQty = null;

    public function __construct(Ingredient $ingredient, float $theoreticalQty)
    {
        $this->ingredient = $ingredient;
        $this->theoreticalQty = $theoreticalQty;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getInventory(): ?Inventory
    {
        return $this->inventory;
    }

    public function setInventory(?Inventory $inventory): static
    {
        $this->inventory = $inventory;

        return $this;
    }

    public function getIngredient(): Ingredient
    {
        return $this->ingredient;
    }

    public function getTheoreticalQty(): float
    {
        return $this->theoreticalQty;
    }

    public function getCountedQty(): ?float
    {
        return $this->countedQty;
    }

    public function setCountedQty(?float $countedQty): static
    {
        $this->inventory?->assertDraft();

        if (null !== $countedQty && $countedQty < 0) {
            throw new \InvalidArgumentException('Une quantité comptée ne peut pas être négative.');
        }

        $this->countedQty = $countedQty;

        return $this;
    }

    public function isCounted(): bool
    {
        return null !== $this->countedQty;
    }

    /** Écart en unité de base (compté − théorique), ou null si la ligne n'est pas comptée. */
    public function getVariance(): ?float
    {
        return null === $this->countedQty ? null : $this->countedQty - $this->theoreticalQty;
    }

    /** Écart en pourcentage du stock théorique, ou null s'il n'est pas calculable. */
    public function getVariancePercent(): ?float
    {
        $variance = $this->getVariance();
        if (null === $variance || 0.0 === $this->theoreticalQty) {
            return null;
        }

        return $variance / $this->theoreticalQty * 100;
    }

    /** Écart valorisé au coût moyen actuel (R6), ou null si non compté ou coût inconnu. */
    public function getVarianceValue(): ?float
    {
        $variance = $this->getVariance();
        $unitCost = $this->ingredient->getUnitCost();

        return null === $variance || null === $unitCost ? null : $variance * $unitCost;
    }

    public function isSignificant(): bool
    {
        $variance = $this->getVariance();
        if (null === $variance) {
            return false;
        }

        // Stock attendu nul mais quelque chose a été compté : toujours à vérifier.
        $percent = $this->getVariancePercent();

        return null === $percent ? abs($variance) > 0.000001 : abs($percent) > self::SIGNIFICANT_VARIANCE_PERCENT;
    }
}
