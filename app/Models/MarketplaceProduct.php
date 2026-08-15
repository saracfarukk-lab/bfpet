<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Marketplace;
use App\Enums\SyncStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id', 'marketplace', 'remote_reference', 'status', 'last_price',
    'last_stock', 'error_message', 'retry_count', 'next_retry_at',
    'last_synced_at', 'price_markup', 'price_markup_type', 'attribute_overrides',
])]
class MarketplaceProduct extends Model
{
    protected $attributes = [
        'status' => 'none',
        'retry_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'marketplace' => Marketplace::class,
            'status' => SyncStatus::class,
            'last_price' => 'decimal:2',
            'last_stock' => 'integer',
            'retry_count' => 'integer',
            'price_markup' => 'decimal:2',
            'attribute_overrides' => 'array',
            'next_retry_at' => 'datetime',
            'last_synced_at' => 'datetime',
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
     * @return BelongsTo<MarketplaceAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(MarketplaceAccount::class, 'marketplace', 'marketplace');
    }

    /**
     * Batch/job sonucu beklenen veya yeniden denenecek kayitlar.
     *
     * @param  Builder<self>  $query
     */
    public function scopeAwaitingResolution(Builder $query): void
    {
        $query->whereIn('status', [SyncStatus::Pending, SyncStatus::Error])
            ->where(function (Builder $q): void {
                $q->whereNull('next_retry_at')->orWhere('next_retry_at', '<=', now());
            })
            ->orderBy('last_synced_at');
    }
}
