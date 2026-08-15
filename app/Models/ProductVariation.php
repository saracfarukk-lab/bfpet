<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StockStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id', 'sku', 'barcode', 'attribute_values', 'regular_price', 'sale_price',
    'manage_stock', 'stock_quantity', 'stock_status', 'weight', 'image_media_id',
    'is_active', 'position', 'legacy_wp_id',
])]
class ProductVariation extends Model
{
    use HasFactory;

    protected $attributes = [
        'manage_stock' => true,
        'stock_quantity' => 0,
        'stock_status' => 'instock',
        'is_active' => true,
        'position' => 0,
    ];

    protected function casts(): array
    {
        return [
            'attribute_values' => 'array',
            'stock_status' => StockStatus::class,
            'regular_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'manage_stock' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_media_id');
    }

    public function effectivePrice(): ?string
    {
        $sale = $this->sale_price;

        if ($sale !== null && (float) $sale > 0 && (float) $sale < (float) $this->regular_price) {
            return $sale;
        }

        return $this->regular_price;
    }

    public function label(): string
    {
        return implode(' / ', array_values($this->attribute_values ?? []));
    }
}
