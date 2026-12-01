<?php

namespace App\Entity;

use App\Enum\DishCategory;
use App\Repository\SetMenuRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Menu composé (« entrée + plat + dessert au choix ») : une offre de prix, pas un plat (Q3).
 * Le client choisit un plat par catégorie présente dans le menu (R3).
 */
#[ORM\Entity(repositoryClass: SetMenuRepository::class)]
#[UniqueEntity(fields: ['name'], message: 'Un menu porte déjà ce nom.')]
class SetMenu
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank(message: 'Le nom du menu est obligatoire.')]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    /** Prix du menu TTC en centimes. */
    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Positive(message: 'Le prix doit être supérieur à zéro.')]
    private ?int $priceCents = null;

    #[ORM\Column]
    private bool $active = true;

    /** @var Collection<int, Dish> */
    #[ORM\ManyToMany(targetEntity: Dish::class)]
    #[ORM\JoinTable(name: 'set_menu_dish')]
    #[Assert\Count(min: 2, minMessage: 'Un menu doit proposer au moins deux plats.')]
    private Collection $dishes;

    public function __construct()
    {
        $this->dishes = new ArrayCollection();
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

    /** @return Collection<int, Dish> */
    public function getDishes(): Collection
    {
        return $this->dishes;
    }

    public function addDish(Dish $dish): static
    {
        if (!$this->dishes->contains($dish)) {
            $this->dishes->add($dish);
        }

        return $this;
    }

    public function removeDish(Dish $dish): static
    {
        $this->dishes->removeElement($dish);

        return $this;
    }

    /**
     * Catégories proposées par le menu, dans l'ordre de la carte (entrée, plat, dessert, boisson).
     *
     * @return list<DishCategory>
     */
    public function getCategories(): array
    {
        $present = array_map(fn (Dish $dish) => $dish->getCategory(), $this->dishes->toArray());

        return array_values(array_filter(
            DishCategory::cases(),
            fn (DishCategory $category) => \in_array($category, $present, true),
        ));
    }

    public function __toString(): string
    {
        return $this->name ?? '';
    }
}
