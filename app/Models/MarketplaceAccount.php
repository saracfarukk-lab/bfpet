<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Marketplace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pazaryeri hesabi ve fiyatlandirma kurallari.
 *
 * API anahtarlari 'credentials' sutununda sifrelenmis olarak durur; loglara
 * ve panel HTML'ine hicbir zaman ham olarak dusmez.
 */
#[Fillable([
    'marketplace', 'label', 'is_active', 'credentials', 'price_markup',
    'price_markup_type', 'include_tax', 'vat_rate', 'sync_price_stock',
    'sync_orders', 'last_order_fetch_at', 'last_price_stock_sync_at',
])]
#[Hidden(['credentials'])]
class MarketplaceAccount extends Model
{
    protected $attributes = [
        'is_active' => false,
        'price_markup' => 0,
        'price_markup_type' => 'percent',
        'include_tax' => false,
        'vat_rate' => 20,
        'sync_price_stock' => false,
        'sync_orders' => false,
    ];

    protected function casts(): array
    {
        return [
            'marketplace' => Marketplace::class,
            'credentials' => 'encrypted:array',
            'is_active' => 'boolean',
            'include_tax' => 'boolean',
            'sync_price_stock' => 'boolean',
            'sync_orders' => 'boolean',
            'price_markup' => 'decimal:2',
            'last_order_fetch_at' => 'datetime',
            'last_price_stock_sync_at' => 'datetime',
        ];
    }

    public function credential(string $key, mixed $default = null): mixed
    {
        return ($this->credentials ?? [])[$key] ?? $default;
    }

    public function hasCredentials(string ...$keys): bool
    {
        $keys = $keys === [] ? $this->marketplace->credentialKeys() : $keys;

        foreach ($keys as $key) {
            if (blank($this->credential($key))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Bos panel alanlari mevcut sifreyi silmesin.
     *
     * @param  array<string, mixed>  $incoming
     * @return array<string, mixed>
     */
    public function mergeCredentials(array $incoming): array
    {
        $current = $this->credentials ?? [];

        foreach ($this->marketplace->credentialKeys() as $key) {
            $value = trim((string) ($incoming[$key] ?? ''));

            if ($value !== '') {
                $current[$key] = $value;
            }
        }

        return $current;
    }

    public static function ensureCatalog(): void
    {
        foreach (Marketplace::cases() as $marketplace) {
            static::query()->firstOrCreate(
                ['marketplace' => $marketplace],
                [
                    'label' => $marketplace->label(),
                    'price_markup' => $marketplace === Marketplace::Trendyol ? 12 : 0,
                    'price_markup_type' => 'percent',
                ],
            );
        }
    }

    /**
     * @return HasMany<MarketplaceProduct, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(MarketplaceProduct::class, 'marketplace', 'marketplace');
    }

    /**
     * Anahtarlarin panelde maskeli gosterimi.
     */
    public function maskedCredential(string $key): ?string
    {
        $value = (string) $this->credential($key, '');

        if ($value === '') {
            return null;
        }

        return str_repeat('•', max(0, mb_strlen($value) - 4)).mb_substr($value, -4);
    }
}
