<?php

declare(strict_types=1);

namespace App\Enums;

enum ProductType: string
{
    case Simple = 'simple';
    case Variable = 'variable';
    case External = 'external';

    public function label(): string
    {
        return match ($this) {
            self::Simple => 'Basit ürün',
            self::Variable => 'Varyasyonlu ürün',
            self::External => 'Dış bağlantılı ürün',
        };
    }

    public function hasVariations(): bool
    {
        return $this === self::Variable;
    }
}
