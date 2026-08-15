<?php

declare(strict_types=1);

namespace App\Enums;

enum StockStatus: string
{
    case InStock = 'instock';
    case OutOfStock = 'outofstock';
    case OnBackorder = 'onbackorder';

    public function label(): string
    {
        return match ($this) {
            self::InStock => 'Stokta',
            self::OutOfStock => 'Tükendi',
            self::OnBackorder => 'Ön siparişe açık',
        };
    }

    public function isPurchasable(): bool
    {
        return $this !== self::OutOfStock;
    }
}
