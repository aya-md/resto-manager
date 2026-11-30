<?php

namespace App\Entity;

use App\Enum\Unit;
use App\Repository\PreparationRepository;
use App\Validator\RecipeRules;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Préparation de base réutilisée par plusieurs plats (sauce, pâte, fond).
 * Elle n'est pas stockée : on décrémente ses ingrédients au prorata de son rendement (D1).
 */
#[ORM\Entity(repositoryClass: PreparationRepository::class)]
#[UniqueEntity(fields: ['name'], message: 'Une préparation porte déjà ce nom.')]
class Preparation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank(message: 'Le nom de la préparation est obligatoire.')]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    /** Quantité produite par une recette (ex. : 2 pour « 2 l de sauce »). */
    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Positive(message: 'Le rendement doit être supérieur à zéro.')]
    private ?float $yieldQuantity = null;

    #[ORM\Column(length: 10, enumType: Unit::class)]
    #[Assert\NotNull(message: 'L\'unité du rendement est obligatoire.')]
    private ?Unit $yieldUnit = null;

    /** @var Collection<int, PreparationLine> */
    #[ORM\OneToMany(targetEntity: PreparationLine::class, mappedBy: 'preparation', cascade: ['persist'], orphanRemoval: true)]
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

    public function getYieldQuantity(): ?float
    {
        return $this->yieldQuantity;
    }

    public function setYieldQuantity(float $yieldQuantity): static
    {
        $this->yieldQuantity = $yieldQuantity;

        return $this;
    }

    public function getYieldUnit(): ?Unit
    {
        return $this->yieldUnit;
    }

    public function setYieldUnit(Unit $yieldUnit): static
    {
        $this->yieldUnit = $yieldUnit;

        return $this;
    }

    /** @return Collection<int, PreparationLine> */
    public function getLines(): Collection
    {
        return $this->lines;
    }

    public function addLine(PreparationLine $line): static
    {
        if (!$this->lines->contains($line)) {
            $this->lines->add($line);
            $line->setPreparation($this);
        }

        return $this;
    }

    public function removeLine(PreparationLine $line): static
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
            $violations[] = 'Une préparation doit contenir au moins un ingrédient.';
        }

        $ingredients = array_map(fn (PreparationLine $line) => $line->getIngredient(), $this->lines->toArray());
        foreach (RecipeRules::findDuplicates($ingredients) as $duplicate) {
            $violations[] = sprintf('« %s » apparaît deux fois dans la préparation.', $duplicate->getName());
        }

        return $violations;
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        foreach ($this->getRuleViolations() as $message) {
            $context->buildViolation($message)->addViolation();
        }
    }

    public function __toString(): string
    {
        return $this->name ?? '';
    }
}
