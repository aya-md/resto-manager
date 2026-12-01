<?php

namespace App\Tests\Integration;

use App\Entity\Ingredient;
use App\Entity\Inventory;
use App\Entity\InventoryLine;
use App\Entity\Purchase;
use App\Entity\PurchaseLine;
use App\Entity\StockMovement;
use App\Entity\Supplier;
use App\Entity\User;
use App\Enum\LossReason;
use App\Enum\StockMovementType;
use App\Enum\Unit;
use App\Service\InventoryService;
use App\Service\LossRecorder;
use App\Service\PurchaseReceiver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

/**
 * Inventaire physique : instantané, ajustements et refus (R6). Achat reçu à 9 h, inventaire à 10 h.
 */
final class InventoryServiceTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    private EntityManagerInterface $entityManager;
    private InventoryService $inventories;
    private User $manager;
    private Ingredient $tomato;
    private Ingredient $saffron;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->inventories = self::getContainer()->get(InventoryService::class);

        $this->manager = (new User())->setEmail('gerant@resto.test')->setFullName('Samira')->setRoles([User::ROLE_MANAGER])->setPassword('inutile-ici');
        $this->tomato = (new Ingredient())->setName('Tomate')->setBaseUnit(Unit::Gram);
        // Jamais acheté : ni stock ni coût (R1).
        $this->saffron = (new Ingredient())->setName('Safran')->setBaseUnit(Unit::Gram);
        $supplier = (new Supplier())->setName('Marché de gros');
        $purchase = (new Purchase($supplier, new \DateTimeImmutable()))
            ->addLine((new PurchaseLine())->setIngredient($this->tomato)->setQuantity(5.0)->setUnit(Unit::Kilogram)->setUnitPriceCents(850));
        foreach ([$this->manager, $this->tomato, $this->saffron, $supplier, $purchase] as $entity) {
            $this->entityManager->persist($entity);
        }

        self::mockTime('2026-12-01 09:00:00');
        self::getContainer()->get(PurchaseReceiver::class)->receive($purchase);
    }

    private function startAt(string $time): Inventory
    {
        self::mockTime('2026-12-01 '.$time);

        return $this->inventories->start($this->manager);
    }

    private function lineFor(Inventory $inventory, Ingredient $ingredient): InventoryLine
    {
        foreach ($inventory->getLines() as $line) {
            if ($line->getIngredient() === $ingredient) {
                return $line;
            }
        }

        self::fail('Ligne d\'inventaire introuvable pour '.$ingredient);
    }

    public function testStartingTakesASnapshotOfEveryIngredient(): void
    {
        $inventory = $this->startAt('10:00:00');

        self::assertCount(2, $inventory->getLines());
        self::assertEqualsWithDelta(5000.0, $this->lineFor($inventory, $this->tomato)->getTheoreticalQty(), 0.000001);
        self::assertEqualsWithDelta(0.0, $this->lineFor($inventory, $this->saffron)->getTheoreticalQty(), 0.000001);
    }

    public function testValidationAdjustsTheStockToTheCountedQuantity(): void
    {
        $inventory = $this->startAt('10:00:00');
        $this->lineFor($inventory, $this->tomato)->setCountedQty(4800.0);

        $this->inventories->validate($inventory, $this->manager);

        self::assertTrue($inventory->isValidated());
        self::assertEqualsWithDelta(4800.0, $this->tomato->getStockQuantity(), 0.000001);

        $adjustments = array_values(array_filter(
            $this->entityManager->getRepository(StockMovement::class)->findBy(['ingredient' => $this->tomato]),
            fn (StockMovement $movement) => StockMovementType::Adjustment === $movement->getType(),
        ));
        self::assertCount(1, $adjustments);
        // 200 g manquants × 0,0085 DH = 1,70 DH d'écart
        self::assertEqualsWithDelta(-1.7, $adjustments[0]->getValue(), 0.000001);
        // Un ajustement ne modifie pas le coût moyen (R6).
        self::assertEqualsWithDelta(0.0085, $this->tomato->getUnitCost(), 0.000001);
    }

    public function testUncountedLinesChangeNothing(): void
    {
        $inventory = $this->startAt('10:00:00');

        $this->inventories->validate($inventory);

        self::assertEqualsWithDelta(5000.0, $this->tomato->getStockQuantity(), 0.000001);
    }

    public function testValidationIsRefusedIfTheStockMovedDuringTheInventory(): void
    {
        $inventory = $this->startAt('10:00:00');
        $this->lineFor($inventory, $this->tomato)->setCountedQty(4800.0);

        // Une perte est déclarée pendant le comptage.
        self::mockTime('2026-12-01 10:15:00');
        self::getContainer()->get(LossRecorder::class)->record($this->tomato, 100.0, Unit::Gram, LossReason::Breakage);

        $this->expectException(\DomainException::class);

        self::mockTime('2026-12-01 10:30:00');
        $this->inventories->validate($inventory);
    }

    public function testASurplusOnAnIngredientNeverBoughtIsRefused(): void
    {
        $inventory = $this->startAt('10:00:00');
        $this->lineFor($inventory, $this->saffron)->setCountedQty(2.0);

        $this->expectException(\DomainException::class);

        $this->inventories->validate($inventory);
    }

    public function testAValidatedInventoryCannotBeValidatedAgain(): void
    {
        $inventory = $this->startAt('10:00:00');
        $this->inventories->validate($inventory);

        $this->expectException(\DomainException::class);

        $this->inventories->validate($inventory);
    }
}
