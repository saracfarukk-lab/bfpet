<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['cart_id', 'product_id', 'product_variation_id', 'variation_key', 'quantity', 'unit_price', 'meta'])]
class CartItem extends Model
{
    protected $attributes = [
        'quantity' => 1,
        'unit_price' => 0,
        'variation_key' => 0,
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        // variation_key yalnizca benzersizlik kisiti icindir; her zaman
        // product_variation_id'den turetilir.
        static::saving(function (self $item): void {
            $item->variation_key = $item->product_variation_id ?? 0;
        });
    }

    /**
     * @return BelongsTo<Cart, $this>
     */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<ProductVariation, $this>
     */
    public function variation(): BelongsTo
    {
        return $this->belongsTo(ProductVariation::class, 'product_variation_id');
    }

    public function lineTotal(): float
    {
        return (float) $this->unit_price * $this->quantity;
    }
}
