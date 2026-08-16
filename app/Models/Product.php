<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Models\Concerns\HasMedia;
use App\Models\Concerns\HasSeoMeta;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'type', 'status', 'name', 'slug', 'sku', 'barcode', 'short_description', 'description',
    'brand_id', 'regular_price', 'sale_price', 'sale_starts_at', 'sale_ends_at', 'cost_price',
    'tax_rate', 'manage_stock', 'stock_quantity', 'stock_status', 'low_stock_threshold',
    'allow_backorders', 'weight', 'length', 'width', 'height', 'is_featured',
    'catalog_visibility', 'position', 'free_shipping', 'show_installments',
    'bulk_quote_enabled', 'average_rating', 'review_count', 'faq', 'legacy_wp_id', 'published_at',
])]
class Product extends Model
{
    use HasFactory, HasMedia, HasSeoMeta, SoftDeletes;

    protected $attributes = [
        'type' => 'simple',
        'status' => 'draft',
        'tax_rate' => 20,
        'manage_stock' => true,
        'stock_quantity' => 0,
        'stock_status' => 'instock',
        'allow_backorders' => false,
        'is_featured' => false,
        'catalog_visibility' => 'visible',
        'position' => 0,
        'free_shipping' => true,
        'show_installments' => true,
        'bulk_quote_enabled' => true,
        'average_rating' => 0,
        'review_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'status' => ProductStatus::class,
            'stock_status' => StockStatus::class,
            'regular_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'average_rating' => 'decimal:2',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
            'published_at' => 'datetime',
            'manage_stock' => 'boolean',
            'allow_backorders' => 'boolean',
            'is_featured' => 'boolean',
            'free_shipping' => 'boolean',
            'show_installments' => 'boolean',
            'bulk_quote_enabled' => 'boolean',
            'faq' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return BelongsToMany<ProductCategory, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ProductCategory::class);
    }

    /**
     * @return BelongsToMany<ProductTag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(ProductTag::class);
    }

    /**
     * @return HasMany<ProductVariation, $this>
     */
    public function variations(): HasMany
    {
        return $this->hasMany(ProductVariation::class)->orderBy('position');
    }

    /**
     * Eloquent'in kendi $attributes dizisiyle karismamasi icin iliskiye
     * "productAttributes" adi verilir.
     *
     * @return HasMany<ProductAttribute, $this>
     */
    public function productAttributes(): HasMany
    {
        return $this->hasMany(ProductAttribute::class)->orderBy('position');
    }

    /**
     * @return HasMany<ProductReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->latest('id');
    }

    /**
     * @return HasMany<MarketplaceProduct, $this>
     */
    public function marketplaceStates(): HasMany
    {
        return $this->hasMany(MarketplaceProduct::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * URL: /urun/{slug}/ — WooCommerce yapisiyla birebir ayni.
     */
    public function url(): string
    {
        return '/'.config('kosar.urls.product_base').'/'.$this->slug.'/';
    }

    public function effectivePrice(): ?string
    {
        return $this->isOnSale() ? $this->sale_price : $this->regular_price;
    }

    public function isOnSale(): bool
    {
        if ($this->sale_price === null || (float) $this->sale_price <= 0) {
            return false;
        }

        if ($this->sale_starts_at !== null && $this->sale_starts_at->isFuture()) {
            return false;
        }

        if ($this->sale_ends_at !== null && $this->sale_ends_at->isPast()) {
            return false;
        }

        return (float) $this->sale_price < (float) $this->regular_price;
    }

    public function discountPercentage(): ?int
    {
        if (! $this->isOnSale() || (float) $this->regular_price <= 0) {
            return null;
        }

        $ratio = 1 - ((float) $this->sale_price / (float) $this->regular_price);

        return (int) round($ratio * 100);
    }

    public function isPurchasable(): bool
    {
        if (! $this->status->isPubliclyVisible()) {
            return false;
        }

        if (($this->type ?? ProductType::Simple)->hasVariations()) {
            $this->loadMissing('variations');

            return $this->variations->contains(function (ProductVariation $variation): bool {
                if (! $variation->is_active || $variation->effectivePrice() === null) {
                    return false;
                }

                return $variation->stock_status->isPurchasable() || ! $variation->manage_stock;
            });
        }

        return $this->effectivePrice() !== null
            && ($this->stock_status->isPurchasable() || $this->allow_backorders);
    }

    /**
     * Vitrin "peşin fiyatına X taksit" satırı. Canlıda faizsiz kademe (3) kullanılır;
     * 6/9 taksit yalnızca taksit tablosunda faizle gösterilir.
     */
    public function installmentCount(): ?int
    {
        if (! $this->show_installments) {
            return null;
        }

        $price = (float) $this->effectivePrice();

        if ($price < (float) config('kosar.installments.min_total')) {
            return null;
        }

        $count = null;

        foreach (config('kosar.installments.tiers') as $tier) {
            if ($price >= (float) $tier['min'] && (float) ($tier['rate'] ?? 0) <= 0) {
                $count = (int) $tier['count'];
            }
        }

        return $count;
    }

    public function hasFreeShipping(): bool
    {
        return $this->free_shipping && (bool) config('kosar.shipping.free_shipping_enabled');
    }

    /**
     * Kart ve detayda gosterilecek birim fiyat. Varyasyonlu urunlerde
     * aktif varyasyonlarin en dusugu kullanilir.
     */
    public function catalogPrice(): ?float
    {
        if (($this->type ?? ProductType::Simple)->hasVariations()) {
            $this->loadMissing('variations');

            $prices = $this->variations
                ->filter(fn (ProductVariation $variation): bool => $variation->is_active)
                ->map(fn (ProductVariation $variation): ?string => $variation->effectivePrice())
                ->filter()
                ->map(fn (string $price): float => (float) $price);

            if ($prices->isNotEmpty()) {
                return $prices->min();
            }
        }

        $price = $this->effectivePrice();

        return $price === null || $price === '' ? null : (float) $price;
    }

    public function catalogCompareAtPrice(): ?float
    {
        if (($this->type ?? ProductType::Simple)->hasVariations()) {
            $this->loadMissing('variations');

            $cheapest = $this->variations
                ->filter(fn (ProductVariation $variation): bool => $variation->is_active && $variation->effectivePrice() !== null)
                ->sortBy(fn (ProductVariation $variation): float => (float) $variation->effectivePrice())
                ->first();

            if ($cheapest === null || $cheapest->regular_price === null) {
                return null;
            }

            $effective = (float) $cheapest->effectivePrice();
            $regular = (float) $cheapest->regular_price;

            return $regular > $effective ? $regular : null;
        }

        return $this->isOnSale() ? (float) $this->regular_price : null;
    }

    public function catalogInstallmentCount(): ?int
    {
        if (! $this->show_installments) {
            return null;
        }

        $price = $this->catalogPrice();

        if ($price === null || $price < (float) config('kosar.installments.min_total')) {
            return null;
        }

        $count = null;

        foreach (config('kosar.installments.tiers') as $tier) {
            if ($price >= (float) $tier['min'] && (float) ($tier['rate'] ?? 0) <= 0) {
                $count = (int) $tier['count'];
            }
        }

        return $count;
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', ProductStatus::Published);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeVisibleInCatalog(Builder $query): void
    {
        $query->published()->whereIn('catalog_visibility', ['visible', 'catalog']);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeVisibleInSearch(Builder $query): void
    {
        $query->published()->whereIn('catalog_visibility', ['visible', 'search']);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        $like = '%'.trim($term).'%';

        $query->where(function (Builder $q) use ($like): void {
            $q->where('name', 'like', $like)
                ->orWhere('sku', 'like', $like)
                ->orWhere('slug', 'like', $like);
        });
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOnSale(Builder $query): void
    {
        $now = now();

        $query->whereNotNull('regular_price')
            ->whereNotNull('sale_price')
            ->where('sale_price', '>', 0)
            ->whereColumn('sale_price', '<', 'regular_price')
            ->where(fn (Builder $q) => $q->whereNull('sale_starts_at')->orWhere('sale_starts_at', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('sale_ends_at')->orWhere('sale_ends_at', '>=', $now));
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeScheduledSale(Builder $query): void
    {
        $query->whereNotNull('sale_price')
            ->where('sale_price', '>', 0)
            ->whereNotNull('sale_starts_at')
            ->where('sale_starts_at', '>', now());
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeExpiredSale(Builder $query): void
    {
        $query->whereNotNull('sale_price')
            ->whereNotNull('sale_ends_at')
            ->where('sale_ends_at', '<', now());
    }
}
