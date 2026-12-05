<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

/**
 * Unit of the base price ("Grundpreis") required by the PAngV for goods sold by
 * weight, volume, length or area. Since 2022 the reference quantity is always 1 unit.
 */
enum BaseUnit: string
{
    case Kilogram = 'kg';
    case Litre = 'l';
    case Metre = 'm';
    case SquareMetre = 'm2';

    public function symbol(): string
    {
        return match ($this) {
            self::Kilogram => 'kg',
            self::Litre => 'l',
            self::Metre => 'm',
            self::SquareMetre => 'm²',
        };
    }
}
