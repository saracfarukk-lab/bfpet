<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\UrlMap;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Kok seviyeden yayinlanan icerikler (sayfa, blog yazisi) icin URL kaydi.
 *
 * Sayfa ve yazi sluglari ayni ad alanini paylastigindan catisma yalnizca
 * url_maps tablosundaki benzersizlik kisitiyla guvenle engellenebilir.
 *
 * @mixin Model
 */
trait HasUrlMap
{
    /**
     * @return MorphOne<UrlMap, $this>
     */
    public function urlMap(): MorphOne
    {
        return $this->morphOne(UrlMap::class, 'routable');
    }

    /**
     * Modelin kanonik yolu. Ornek: /hakkimizda/
     */
    abstract public function canonicalPath(): string;

    public function syncUrlMap(): void
    {
        UrlMap::query()->updateOrCreate(
            ['routable_type' => $this->getMorphClass(), 'routable_id' => $this->getKey()],
            ['path' => UrlMap::normalize($this->canonicalPath())],
        );
    }

    protected static function bootHasUrlMap(): void
    {
        static::saved(function ($model): void {
            $model->syncUrlMap();
        });

        static::deleted(function ($model): void {
            $model->urlMap()->delete();
        });
    }
}
