<?php

namespace App\Tests\Unit\Service;

use App\Service\SetMenuPriceSplitter;
use PHPUnit\Framework\TestCase;

/**
 * Répartition du prix d'un menu entre ses plats (Q3, R3).
 */
final class SetMenuPriceSplitterTest extends TestCase
{
    public function testSplitsInProportionToTheCartePrices(): void
    {
        // Menu à 150 DH : harira 35 DH, tajine 90 DH, tarte 45 DH (170 DH à la carte).
        $shares = (new SetMenuPriceSplitter())->split(15000, [3500, 9000, 4500]);

        self::assertSame([3088, 7941, 3971], $shares);
    }

    public function testTheSharesAlwaysAddUpToTheMenuPrice(): void
    {
        // 100 DH en trois parts égales : 33,33 + 33,33 + 33,34.
        $shares = (new SetMenuPriceSplitter())->split(10000, [1000, 1000, 1000]);

        self::assertSame([3333, 3333, 3334], $shares);
        self::assertSame(10000, array_sum($shares));
    }

    public function testASingleDishGetsTheWholePrice(): void
    {
        self::assertSame([12000], (new SetMenuPriceSplitter())->split(12000, [9000]));
    }

    public function testRefusesAnEmptyChoice(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new SetMenuPriceSplitter())->split(12000, []);
    }
}
