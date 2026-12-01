<?php

namespace App\Service;

use App\Entity\CustomerOrder;
use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\OrderItem;
use App\Entity\SetMenu;
use App\Entity\User;
use App\Enum\OrderItemStatus;
use App\Enum\StockMovementType;
use App\Exception\DishUnavailableException;
use App\Model\IngredientRequirement;
use App\Repository\CustomerOrderRepository;
use App\Repository\StockMovementRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Prise de commande et envoi en cuisine (D3, R4) : le cœur des règles du niveau 2.
 */
final class OrderService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CustomerOrderRepository $orders,
        private readonly StockMovementRepository $movements,
        private readonly RecipeCalculator $recipes,
        private readonly SetMenuPriceSplitter $priceSplitter,
        private readonly StockLedger $ledger,
        private readonly ClockInterface $clock,
    ) {
    }

    public function openOrder(int $tableNumber, User $waiter): CustomerOrder
    {
        if (null !== $this->orders->findOpenForTable($tableNumber)) {
            throw new \DomainException(sprintf('La table %d a déjà une commande ouverte.', $tableNumber));
        }

        $order = new CustomerOrder($tableNumber, $waiter, $this->clock->now());
        $this->entityManager->persist($order);
        $this->entityManager->flush();

        return $order;
    }

    /** Ajoute un plat à la carte au panier de la table (statut « draft »). */
    public function addDish(CustomerOrder $order, Dish $dish, int $quantity = 1): OrderItem
    {
        $this->assertOrderable($dish, $quantity);

        // R13 : le prix est figé à l'ajout au panier.
        $item = new OrderItem($dish, $quantity, $dish->getPriceCents());
        $order->addItem($item);
        $this->entityManager->flush();

        return $item;
    }

    /**
     * Ajoute un menu : un plat choisi par catégorie du menu, prix réparti entre eux (Q3, R3).
     *
     * @param list<Dish> $choices
     *
     * @return list<OrderItem>
     */
    public function addSetMenu(CustomerOrder $order, SetMenu $menu, array $choices): array
    {
        if (!$menu->isActive()) {
            throw new \DomainException('Ce menu n\'est pas proposé actuellement.');
        }

        $choices = array_values($choices);
        $chosenCategories = array_map(fn (Dish $dish) => $dish->getCategory(), $choices);
        $isOnePerCategory = \count($choices) === \count($menu->getCategories())
            && \count($chosenCategories) === \count(array_unique(array_map(fn ($category) => $category->value, $chosenCategories)));

        foreach ($choices as $dish) {
            if (!$menu->getDishes()->contains($dish)) {
                throw new \DomainException(sprintf('« %s » ne fait pas partie du menu « %s ».', $dish, $menu));
            }
        }
        if (!$isOnePerCategory) {
            throw new \DomainException('Choisissez exactement un plat par catégorie du menu.');
        }

        foreach ($choices as $dish) {
            $this->assertOrderable($dish, 1);
        }

        $shares = $this->priceSplitter->split($menu->getPriceCents(), array_map(fn (Dish $dish) => $dish->getPriceCents(), $choices));

        $items = [];
        foreach ($choices as $index => $dish) {
            $item = new OrderItem($dish, 1, $shares[$index], $menu);
            $order->addItem($item);
            $items[] = $item;
        }
        $this->entityManager->flush();

        return $items;
    }

    /**
     * Envoie en cuisine tous les plats du panier : coût figé et stock décrémenté (D3, Q1),
     * dans une seule transaction, ingrédients verrouillés (R4).
     */
    public function sendToKitchen(CustomerOrder $order, ?User $sentBy = null): void
    {
        $drafts = $order->getItemsWithStatus(OrderItemStatus::Draft);
        if ([] === $drafts) {
            throw new \DomainException('Aucun plat à envoyer en cuisine.');
        }

        // Besoins additionnés de tout le panier : deux plats peuvent se disputer le même ingrédient.
        $requirements = $this->recipes->merge(...array_map(
            fn (OrderItem $item) => $this->recipes->requirementsFor($item->getDish(), $item->getQuantity()),
            $drafts,
        ));

        // 1re vérification hors transaction : l'écran peut afficher l'erreur (EntityManager intact).
        $this->assertStockCovers($requirements, $drafts);

        $this->entityManager->wrapInTransaction(function () use ($drafts, $requirements, $sentBy): void {
            // Verrou (R4) : on relit chaque ingrédient avec SELECT … FOR UPDATE. Un autre envoi
            // sur les mêmes ingrédients attend la fin de cette transaction. Ordre fixe (par id)
            // pour que deux envois ne s'attendent jamais mutuellement (interblocage).
            $ingredients = array_values(array_map(fn (IngredientRequirement $requirement) => $requirement->ingredient, $requirements));
            usort($ingredients, fn (Ingredient $a, Ingredient $b) => $a->getId() <=> $b->getId());
            foreach ($ingredients as $ingredient) {
                $this->entityManager->refresh($ingredient, LockMode::PESSIMISTIC_WRITE);
            }

            // 2e vérification avec les stocks relus et verrouillés : c'est elle qui fait foi.
            $this->assertStockCovers($requirements, $drafts);

            $now = $this->clock->now();
            foreach ($drafts as $item) {
                $cost = $this->recipes->costOf($item->getDish());
                if (null === $cost) {
                    // Impossible en pratique : du stock implique un achat, donc un coût (R1).
                    throw new \LogicException(sprintf('Coût inconnu pour « %s ».', $item->getDish()));
                }

                $item->markSent($cost, $now);

                foreach ($this->recipes->requirementsFor($item->getDish(), $item->getQuantity()) as $requirement) {
                    $this->ledger->record($requirement->ingredient, StockMovementType::Consumption, -$requirement->quantity, $now, $sentBy, $item);
                }
            }
        });
    }

    /** Fait avancer un plat (cuisine : en préparation, prêt ; serveur : servi), ou l'annule. */
    public function advance(OrderItem $item, OrderItemStatus $next, ?User $by = null): void
    {
        if (OrderItemStatus::Cancelled === $next) {
            $this->cancelItem($item, $by);

            return;
        }

        $item->changeStatus($next);
        $this->entityManager->flush();
    }

    /**
     * Annule un plat (R4) : restitution du stock seulement s'il n'est pas encore en préparation.
     */
    public function cancelItem(OrderItem $item, ?User $cancelledBy = null): void
    {
        if (OrderItemStatus::Pending !== $item->getStatus()) {
            // Panier : rien n'a été consommé. En préparation : les ingrédients sont déjà utilisés.
            // Servi : refusé par la transition (exception levée ici, hors transaction).
            $item->changeStatus(OrderItemStatus::Cancelled);
            $this->entityManager->flush();

            return;
        }

        $this->entityManager->wrapInTransaction(function () use ($item, $cancelledBy): void {
            $now = $this->clock->now();

            foreach ($this->movements->findBy(['orderItem' => $item]) as $movement) {
                if (StockMovementType::Consumption !== $movement->getType()) {
                    continue;
                }

                // On restitue exactement ce qui avait été consommé, même si la fiche a changé depuis.
                $this->ledger->record(
                    $movement->getIngredient(),
                    StockMovementType::Cancellation,
                    -$movement->getQuantity(),
                    $now,
                    $cancelledBy,
                    $item,
                    unitCost: $movement->getUnitCost(),
                );
            }

            $item->changeStatus(OrderItemStatus::Cancelled);
        });
    }

    public function closeOrder(CustomerOrder $order): void
    {
        $order->close($this->clock->now());
        $this->entityManager->flush();
    }

    private function assertOrderable(Dish $dish, int $quantity): void
    {
        if (!$dish->isActive()) {
            throw new \DomainException(sprintf('« %s » n\'est pas à la carte actuellement.', $dish));
        }

        $missing = $this->recipes->missingIngredients($this->recipes->requirementsFor($dish, $quantity));
        if ([] !== $missing) {
            throw new DishUnavailableException([(string) $dish], $missing);
        }
    }

    /**
     * @param array<int, IngredientRequirement> $requirements
     * @param list<OrderItem>                   $drafts
     */
    private function assertStockCovers(array $requirements, array $drafts): void
    {
        $missing = $this->recipes->missingIngredients($requirements);
        if ([] === $missing) {
            return;
        }

        // Pour le message : les plats du panier qui utilisent un ingrédient manquant.
        $dishNames = [];
        foreach ($drafts as $item) {
            foreach ($this->recipes->requirementsFor($item->getDish()) as $requirement) {
                if (\in_array($requirement->ingredient, $missing, true)) {
                    $dishNames[] = (string) $item->getDish();
                    break;
                }
            }
        }

        throw new DishUnavailableException(array_values(array_unique($dishNames)), $missing);
    }
}
