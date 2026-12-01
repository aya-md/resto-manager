<?php

namespace App\Enum;

/**
 * Unités utilisables dans les fiches techniques, les achats et les pertes.
 * Les unités de base (g, ml, pièce) sont celles dans lesquelles le stock est stocké.
 */
enum Unit: string
{
    case Kilogram = 'kg';
    case Gram = 'g';
    case Liter = 'l';
    case Centiliter = 'cl';
    case Milliliter = 'ml';
    case Piece = 'piece';

    /** Libellé affiché dans l'interface. */
    public function label(): string
    {
        return match ($this) {
            self::Kilogram => 'kg',
            self::Gram => 'g',
            self::Liter => 'l',
            self::Centiliter => 'cl',
            self::Milliliter => 'ml',
            self::Piece => 'pièce',
        };
    }

    public function dimension(): Dimension
    {
        return match ($this) {
            self::Kilogram, self::Gram => Dimension::Mass,
            self::Liter, self::Centiliter, self::Milliliter => Dimension::Volume,
            self::Piece => Dimension::Count,
        };
    }

    /**
     * Nombre d'unités de base contenues dans une unité (1 kg = 1000 g, 1 cl = 10 ml).
     */
    public function factorToBase(): float
    {
        return match ($this) {
            self::Kilogram, self::Liter => 1000.0,
            self::Centiliter => 10.0,
            self::Gram, self::Milliliter, self::Piece => 1.0,
        };
    }

    public function baseUnit(): self
    {
        return match ($this->dimension()) {
            Dimension::Mass => self::Gram,
            Dimension::Volume => self::Milliliter,
            Dimension::Count => self::Piece,
        };
    }

    public function isBase(): bool
    {
        return $this->baseUnit() === $this;
    }

    public function isCompatibleWith(self $other): bool
    {
        return $this->dimension() === $other->dimension();
    }
}
