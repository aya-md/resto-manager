<?php

namespace App\Entity;

use App\Enum\Unit;
use App\Exception\InsufficientStockException;
use App\Repository\IngredientRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: IngredientRepository::class)]
#[UniqueEntity(fields: ['name'], message: 'Un ingrédient porte déjà ce nom.')]
class Ingredient
{
    // Tolérance pour les calculs en flottants : 0,1 + 0,2 ne fait pas exactement 0,3.
    private const EPSILON = 0.000001;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank(message: 'Le nom de l\'ingrédient est obligatoire.')]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    /** Unité dans laquelle le stock est tenu : g, ml ou pièce uniquement. */
    #[ORM\Column(length: 10, enumType: Unit::class)]
    #[Assert\NotNull(message: 'L\'unité de base est obligatoire.')]
    #[Assert\Choice(choices: [Unit::Gram, Unit::Milliliter, Unit::Piece], message: 'L\'unité de base doit être g, ml ou pièce.')]
    private ?Unit $baseUnit = null;

    /** Stock en unité de base. Pas de setter : il ne change que par des mouvements de stock (D4). */
    #[ORM\Column]
    private float $stockQuantity = 0.0;

    /** En dessous de ce seuil (en unité de base), on propose de réapprovisionner. */
    #[ORM\Column]
    #[Assert\PositiveOrZero(message: 'Le seuil ne peut pas être négatif.')]
    private float $alertThreshold = 0.0;

    /** Coût moyen pondéré en DH par unité de base. Vide tant qu'aucun achat n'a été reçu (R1). */
    #[ORM\Column(nullable: true)]
    private ?float $unitCost = null;

    /** Fournisseur par défaut, facultatif. S'il est supprimé, l'ingrédient reste sans fournisseur. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Supplier $supplier = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getBaseUnit(): ?Unit
    {
        return $this->baseUnit;
    }

    public function setBaseUnit(Unit $baseUnit): static
    {
        // Changer d'unité avec du stock rendrait la quantité absurde (500 g deviendraient 500 ml).
        if ($baseUnit !== $this->baseUnit && abs($this->stockQuantity) > self::EPSILON) {
            throw new \DomainException('Impossible de changer l\'unité de base d\'un ingrédient qui a du stock.');
        }

        $this->baseUnit = $baseUnit;

        return $this;
    }

    public function getStockQuantity(): float
    {
        return $this->stockQuantity;
    }

    /**
     * Applique une variation de stock (positive ou négative, en unité de base).
     * À n'appeler que depuis le service de stock, qui crée le mouvement correspondant.
     *
     * @throws InsufficientStockException si le stock deviendrait négatif (Q4)
     */
    public function changeStock(float $delta): void
    {
        $newQuantity = $this->stockQuantity + $delta;

        if ($newQuantity < -self::EPSILON) {
            throw new InsufficientStockException($this, -$delta);
        }

        // Un résultat très proche de zéro (±0,000001) n'est qu'une erreur d'arrondi : on le ramène à zéro.
        $this->stockQuantity = abs($newQuantity) < self::EPSILON ? 0.0 : $newQuantity;
    }

    public function getAlertThreshold(): float
    {
        return $this->alertThreshold;
    }

    public function setAlertThreshold(float $alertThreshold): static
    {
        $this->alertThreshold = $alertThreshold;

        return $this;
    }

    public function isBelowThreshold(): bool
    {
        return $this->stockQuantity <= $this->alertThreshold;
    }

    public function getUnitCost(): ?float
    {
        return $this->unitCost;
    }

    /** À n'appeler que depuis le calcul du coût moyen, à la réception d'un achat. */
    public function setUnitCost(float $unitCost): static
    {
        $this->unitCost = $unitCost;

        return $this;
    }

    public function getSupplier(): ?Supplier
    {
        return $this->supplier;
    }

    public function setSupplier(?Supplier $supplier): static
    {
        $this->supplier = $supplier;

        return $this;
    }

    public function __toString(): string
    {
        return $this->name ?? '';
    }
}
