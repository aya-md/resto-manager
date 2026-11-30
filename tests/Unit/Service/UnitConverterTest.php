<?php

namespace App\Tests\Unit\Service;

use App\Enum\Unit;
use App\Exception\IncompatibleUnitException;
use App\Service\UnitConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UnitConverterTest extends TestCase
{
    private UnitConverter $converter;

    protected function setUp(): void
    {
        $this->converter = new UnitConverter();
    }

    public static function compatibleConversions(): iterable
    {
        yield 'kg vers g' => [1.5, Unit::Kilogram, Unit::Gram, 1500.0];
        yield 'g vers kg' => [500.0, Unit::Gram, Unit::Kilogram, 0.5];
        yield 'l vers ml' => [0.75, Unit::Liter, Unit::Milliliter, 750.0];
        yield 'cl vers ml' => [25.0, Unit::Centiliter, Unit::Milliliter, 250.0];
        yield 'l vers cl' => [1.0, Unit::Liter, Unit::Centiliter, 100.0];
        yield 'fraction de pièce' => [0.5, Unit::Piece, Unit::Piece, 0.5];
        yield 'même unité' => [42.0, Unit::Gram, Unit::Gram, 42.0];
    }

    #[DataProvider('compatibleConversions')]
    public function testConvertsCompatibleUnits(float $quantity, Unit $from, Unit $to, float $expected): void
    {
        // Comparaison avec une tolérance : les flottants ne sont pas exacts.
        self::assertEqualsWithDelta($expected, $this->converter->convert($quantity, $from, $to), 0.000001);
    }

    public static function incompatibleConversions(): iterable
    {
        yield 'masse vers volume' => [Unit::Kilogram, Unit::Milliliter];
        yield 'volume vers masse' => [Unit::Liter, Unit::Gram];
        yield 'pièce vers masse' => [Unit::Piece, Unit::Gram];
    }

    #[DataProvider('incompatibleConversions')]
    public function testRefusesIncompatibleUnits(Unit $from, Unit $to): void
    {
        $this->expectException(IncompatibleUnitException::class);

        $this->converter->convert(1.0, $from, $to);
    }

    public function testKnowsTheBaseUnitOfEachUnit(): void
    {
        self::assertSame(Unit::Gram, Unit::Kilogram->baseUnit());
        self::assertSame(Unit::Milliliter, Unit::Centiliter->baseUnit());
        self::assertSame(Unit::Piece, Unit::Piece->baseUnit());
        self::assertTrue(Unit::Gram->isBase());
        self::assertFalse(Unit::Liter->isBase());
    }
}
