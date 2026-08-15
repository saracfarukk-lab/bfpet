<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Odeme tamamlanana kadar stogu tutar. Suresi gecmis rezervasyonlar
 * zamanlanmis is tarafindan serbest birakilir.
 */
#[Fillable([
    'product_id', 'product_variation_id', 'order_id',
    'cart_token', 'quantity', 'expires_at', 'released_at',
])]
class StockReservation extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'expires_at' => 'datetime',
            'released_at' => 'datetime',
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
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('released_at')
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeExpired(Builder $query): void
    {
        $query->whereNull('released_at')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now());
    }
}
