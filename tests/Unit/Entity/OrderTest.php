<?php

namespace App\Tests\Unit\Entity;

use App\Entity\CustomerOrder;
use App\Entity\Dish;
use App\Entity\OrderItem;
use App\Entity\SetMenu;
use App\Entity\User;
use App\Enum\DishCategory;
use App\Enum\OrderItemStatus;
use App\Exception\InvalidStatusTransitionException;
use PHPUnit\Framework\TestCase;

/**
 * Cycle de vie des commandes et des lignes de commande (DECISIONS.md, R4).
 */
final class OrderTest extends TestCase
{
    private function dish(string $name = 'Tajine kefta', DishCategory $category = DishCategory::Main): Dish
    {
        return (new Dish())->setName($name)->setCategory($category)->setPriceCents(9000);
    }

    private function order(): CustomerOrder
    {
        $waiter = (new User())->setEmail('serveur1@resto.test')->setFullName('Karim');

        return new CustomerOrder(5, $waiter, new \DateTimeImmutable('2026-12-01 12:00'));
    }

    private function sentItem(): OrderItem
    {
        $item = new OrderItem($this->dish(), 1, 9000);
        $item->markSent(32.5, new \DateTimeImmutable('2026-12-01 12:05'));

        return $item;
    }

    public function testANewItemStartsInTheBasket(): void
    {
        self::assertSame(OrderItemStatus::Draft, (new OrderItem($this->dish(), 2, 9000))->getStatus());
    }

    public function testSendingFreezesTheCostAndTheTime(): void
    {
        $item = $this->sentItem();

        self::assertSame(OrderItemStatus::Pending, $item->getStatus());
        self::assertSame(32.5, $item->getUnitCost());
        self::assertEquals(new \DateTimeImmutable('2026-12-01 12:05'), $item->getSentAt());
    }

    public function testFollowsTheKitchenWorkflowUntilServed(): void
    {
        $item = $this->sentItem();

        $item->changeStatus(OrderItemStatus::InProgress);
        $item->changeStatus(OrderItemStatus::Ready);
        $item->changeStatus(OrderItemStatus::Served);

        self::assertSame(OrderItemStatus::Served, $item->getStatus());
    }

    public function testCannotGoBackwards(): void
    {
        $item = $this->sentItem();
        $item->changeStatus(OrderItemStatus::InProgress);
        $item->changeStatus(OrderItemStatus::Ready);

        $this->expectException(InvalidStatusTransitionException::class);

        $item->changeStatus(OrderItemStatus::InProgress);
    }

    public function testCannotServeADishThatIsNotReady(): void
    {
        $this->expectException(InvalidStatusTransitionException::class);

        $this->sentItem()->changeStatus(OrderItemStatus::Served);
    }

    public function testCannotCancelAServedDish(): void
    {
        $item = $this->sentItem();
        $item->changeStatus(OrderItemStatus::InProgress);
        $item->changeStatus(OrderItemStatus::Ready);
        $item->changeStatus(OrderItemStatus::Served);

        $this->expectException(InvalidStatusTransitionException::class);

        $item->changeStatus(OrderItemStatus::Cancelled);
    }

    public function testPendingCanOnlyBeReachedBySending(): void
    {
        $this->expectException(\LogicException::class);

        (new OrderItem($this->dish(), 1, 9000))->changeStatus(OrderItemStatus::Pending);
    }

    public function testAnOrderCannotBeClosedWhileADishIsStillInTheKitchen(): void
    {
        $order = $this->order()->addItem($this->sentItem());

        $this->expectException(\DomainException::class);

        $order->close(new \DateTimeImmutable('2026-12-01 13:30'));
    }

    public function testAnOrderCanBeClosedWhenEveryDishIsServedOrCancelled(): void
    {
        $served = $this->sentItem();
        $served->changeStatus(OrderItemStatus::InProgress);
        $served->changeStatus(OrderItemStatus::Ready);
        $served->changeStatus(OrderItemStatus::Served);
        $cancelled = $this->sentItem();
        $cancelled->changeStatus(OrderItemStatus::Cancelled);

        $order = $this->order()->addItem($served)->addItem($cancelled);
        $order->close(new \DateTimeImmutable('2026-12-01 13:30'));

        self::assertFalse($order->isOpen());
    }

    public function testCannotAddADishToAClosedOrder(): void
    {
        $order = $this->order();
        $order->close(new \DateTimeImmutable('2026-12-01 13:30'));

        $this->expectException(\DomainException::class);

        $order->addItem(new OrderItem($this->dish(), 1, 9000));
    }

    public function testTheTotalIgnoresCancelledDishes(): void
    {
        $cancelled = new OrderItem($this->dish('Harira', DishCategory::Starter), 1, 3500);
        $cancelled->changeStatus(OrderItemStatus::Cancelled);

        $order = $this->order()
            ->addItem(new OrderItem($this->dish(), 2, 9000))
            ->addItem($cancelled);

        self::assertSame(18000, $order->getTotalCents());
    }

    public function testASetMenuListsItsCategoriesInMenuOrder(): void
    {
        $menu = (new SetMenu())
            ->setName('Menu du jour')
            ->setPriceCents(15000)
            ->addDish($this->dish('Tarte au citron', DishCategory::Dessert))
            ->addDish($this->dish('Harira', DishCategory::Starter))
            ->addDish($this->dish('Tajine kefta', DishCategory::Main))
            ->addDish($this->dish('Couscous', DishCategory::Main));

        self::assertSame([DishCategory::Starter, DishCategory::Main, DishCategory::Dessert], $menu->getCategories());
    }
}
