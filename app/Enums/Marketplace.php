<?php

declare(strict_types=1);

namespace App\Enums;

enum Marketplace: string
{
    case Trendyol = 'trendyol';
    case Hepsiburada = 'hepsiburada';
    case Pazarama = 'pazarama';
    case N11 = 'n11';
    case Akakce = 'akakce';

    public function label(): string
    {
        return match ($this) {
            self::Trendyol => 'Trendyol',
            self::Hepsiburada => 'Hepsiburada',
            self::Pazarama => 'Pazarama',
            self::N11 => 'N11',
            self::Akakce => 'Akakçe',
        };
    }

    /**
     * Urun gonderimi asenkron mu? Asenkron olanlarda gonderim sonrasi durum
     * "pending" kalir ve batch/job sorgusuyla sonuclandirilir.
     */
    public function usesAsyncProductCreate(): bool
    {
        return match ($this) {
            self::Trendyol, self::Hepsiburada, self::Pazarama => true,
            self::N11, self::Akakce => false,
        };
    }

    /**
     * Akakce yalnizca token korumali XML feed ile beslenir; urun API'si yoktur.
     */
    public function supportsProductApi(): bool
    {
        return $this !== self::Akakce;
    }

    public function supportsOrderApi(): bool
    {
        return $this !== self::Akakce;
    }

    /**
     * @return list<string>
     */
    public function credentialKeys(): array
    {
        return match ($this) {
            self::Trendyol => ['supplier_id', 'api_key', 'api_secret'],
            self::Hepsiburada => ['merchant_id', 'username', 'api_key'],
            self::Pazarama => ['api_key', 'api_secret'],
            self::N11 => ['app_key', 'app_secret'],
            self::Akakce => ['feed_token'],
        };
    }

    public function credentialLabel(string $key): string
    {
        return match ($key) {
            'supplier_id' => 'Tedarikçi ID',
            'merchant_id' => 'Merchant ID',
            'username' => 'Kullanıcı adı',
            'api_key' => 'API anahtarı',
            'api_secret' => 'API gizli anahtarı',
            'app_key' => 'App key',
            'app_secret' => 'App secret',
            'feed_token' => 'Feed token',
            default => $key,
        };
    }

    public function normalizeVatRate(int $rate): int
    {
        if ($this !== self::Trendyol) {
            return $rate;
        }

        return match ($rate) {
            8 => 10,
            18 => 20,
            0, 1, 10, 20 => $rate,
            default => 20,
        };
    }

    /**
     * @return list<self>
     */
    public static function withProductApi(): array
    {
        return array_values(array_filter(self::cases(), fn (self $m): bool => $m->supportsProductApi()));
    }
}
