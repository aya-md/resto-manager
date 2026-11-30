<?php

namespace App\Entity;

use App\Enum\Unit;
use App\Validator\RecipeRules;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Une ligne de fiche technique : soit un ingrédient brut, soit une préparation de base (MODELE.md, choix 4).
 */
#[ORM\Entity]
class DishLine
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Supprimer un plat supprime sa fiche technique.
    #[ORM\ManyToOne(inversedBy: 'lines')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Dish $dish = null;

    // Pas de onDelete : un ingrédient ou une préparation utilisés ne peuvent pas être supprimés.
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Ingredient $ingredient = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Preparation $preparation = null;

    /** Quantité pour une portion. */
    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Positive(message: 'La quantité doit être supérieure à zéro.')]
    private ?float $quantity = null;

    #[ORM\Column(length: 10, enumType: Unit::class)]
    #[Assert\NotNull(message: 'L\'unité est obligatoire.')]
    private ?Unit $unit = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDish(): ?Dish
    {
        return $this->dish;
    }

    public function setDish(?Dish $dish): static
    {
        $this->dish = $dish;

        return $this;
    }

    public function getIngredient(): ?Ingredient
    {
        return $this->ingredient;
    }

    public function setIngredient(?Ingredient $ingredient): static
    {
        $this->ingredient = $ingredient;

        return $this;
    }

    public function getPreparation(): ?Preparation
    {
        return $this->preparation;
    }

    public function setPreparation(?Preparation $preparation): static
    {
        $this->preparation = $preparation;

        return $this;
    }

    public function getQuantity(): ?float
    {
        return $this->quantity;
    }

    public function setQuantity(float $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getUnit(): ?Unit
    {
        return $this->unit;
    }

    public function setUnit(Unit $unit): static
    {
        $this->unit = $unit;

        return $this;
    }

    /** @return list<string> */
    public function getRuleViolations(): array
    {
        // Exactement l'un des deux : ingrédient OU préparation.
        if ((null === $this->ingredient) === (null === $this->preparation)) {
            return ['Choisissez soit un ingrédient, soit une préparation de base (un seul des deux).'];
        }

        $message = null !== $this->ingredient
            ? RecipeRules::checkUnit($this->unit, $this->ingredient->getBaseUnit(), (string) $this->ingredient)
            : RecipeRules::checkUnit($this->unit, $this->preparation->getYieldUnit(), (string) $this->preparation);

        return null === $message ? [] : [$message];
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        foreach ($this->getRuleViolations() as $message) {
            $context->buildViolation($message)->addViolation();
        }
    }
}
