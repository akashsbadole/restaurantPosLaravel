<?php

namespace App\Enums;

enum InventoryStatus: string
{
    case InStock = 'in_stock';
    case LowStock = 'low_stock';
    case OutOfStock = 'out_of_stock';

    public function label(): string
    {
        return match ($this) {
            self::InStock => 'In Stock',
            self::LowStock => 'Low Stock',
            self::OutOfStock => 'Out of Stock',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::InStock => 'bg-emerald-100 text-emerald-700',
            self::LowStock => 'bg-amber-100 text-amber-700',
            self::OutOfStock => 'bg-red-100 text-red-700',
        };
    }
}
