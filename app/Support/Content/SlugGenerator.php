<?php

declare(strict_types=1);

namespace App\Support\Content;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Slug uretimi.
 *
 * Eski WooCommerce sluglari import sirasinda oldugu gibi tasinir; bu sinif
 * yalnizca panelden olusturulan yeni kayitlar icindir. Turkce karakterler
 * ASCII karsiliklarina cevrilir (ş->s, ğ->g, ı->i, ö->o, ü->u, ç->c).
 */
final class SlugGenerator
{
    /**
     * @param  class-string<Model>  $modelClass
     * @param  \Closure(Builder<Model>): void|null  $scope  Benzersizligin dar bir kapsamda arandigi durumlar
     *                                                      icin (orn. ayni ust kategori altinda).
     */
    public function unique(
        string $source,
        string $modelClass,
        ?int $ignoreId = null,
        string $column = 'slug',
        ?\Closure $scope = null,
    ): string {
        $base = $this->slugify($source);
        $slug = $base;
        $suffix = 2;

        while ($this->exists($modelClass, $column, $slug, $ignoreId, $scope)) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    public function slugify(string $source): string
    {
        $slug = Str::slug($source);

        // Basligin tamami noktalama ise bos slug olusur; kayit URL'siz kalmasin.
        return $slug !== '' ? $slug : 'kayit-'.Str::lower(Str::random(6));
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @param  \Closure(Builder<Model>): void|null  $scope
     */
    private function exists(
        string $modelClass,
        string $column,
        string $slug,
        ?int $ignoreId,
        ?\Closure $scope,
    ): bool {
        $query = $modelClass::query()->where($column, $slug);

        if (in_array(SoftDeletes::class, class_uses_recursive($modelClass), true)) {
            $query->withTrashed();
        }

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        if ($scope !== null) {
            $scope($query);
        }

        return $query->exists();
    }
}
