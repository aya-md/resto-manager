<?php

namespace App\Entity;

use App\Enum\DishCategory;
use App\Repository\DishRepository;
use App\Validator\RecipeRules;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: DishRepository::class)]
#[UniqueEntity(fields: ['name'], message: 'Un plat porte déjà ce nom.')]
class Dish
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank(message: 'Le nom du plat est obligatoire.')]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    #[ORM\Column(length: 20, enumType: DishCategory::class)]
    #[Assert\NotNull(message: 'La catégorie est obligatoire.')]
    private ?DishCategory $category = null;

    /** Prix de vente TTC en centimes de dirham (D6) : 8500 = 85,00 DH. */
    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Positive(message: 'Le prix doit être supérieur à zéro.')]
    private ?int $priceCents = null;

    /** Présent sur la carte de la saison en cours (R3). */
    #[ORM\Column]
    private bool $active = true;

    /** @var Collection<int, DishLine> */
    #[ORM\OneToMany(targetEntity: DishLine::class, mappedBy: 'dish', cascade: ['persist'], orphanRemoval: true)]
    #[Assert\Valid]
    private Collection $lines;

    public function __construct()
    {
        $this->lines = new ArrayCollection();
    }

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

    public function getCategory(): ?DishCategory
    {
        return $this->category;
    }

    public function setCategory(DishCategory $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getPriceCents(): ?int
    {
        return $this->priceCents;
    }

    public function setPriceCents(int $priceCents): static
    {
        $this->priceCents = $priceCents;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): static
    {
        $this->active = $active;

        return $this;
    }

    /** @return Collection<int, DishLine> */
    public function getLines(): Collection
    {
        return $this->lines;
    }

    public function addLine(DishLine $line): static
    {
        if (!$this->lines->contains($line)) {
            $this->lines->add($line);
            $line->setDish($this);
        }

        return $this;
    }

    public function removeLine(DishLine $line): static
    {
        $this->lines->removeElement($line);

        return $this;
    }

    /**
     * Règles de R2, écrites ici pour être testées sans base de données.
     *
     * @return list<string>
     */
    public function getRuleViolations(): array
    {
        $violations = [];

        if ($this->lines->isEmpty()) {
            $violations[] = 'Un plat doit avoir au moins une ligne de fiche technique.';
        }

        // Seuls les ingrédients directs comptent : le même ingrédient via une préparation est autorisé.
        $ingredients = array_map(fn (DishLine $line) => $line->getIngredient(), $this->lines->toArray());
        foreach (RecipeRules::findDuplicates($ingredients) as $duplicate) {
            $violations[] = sprintf('« %s » apparaît deux fois dans la fiche technique.', $duplicate->getName());
        }

        return $violations;
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        foreach ($this->getRuleViolations() as $message) {
            $context->buildViolation($message)->atPath('lines')->addViolation();
        }
    }

    public function __toString(): string
    {
        return $this->name ?? '';
    }
}
