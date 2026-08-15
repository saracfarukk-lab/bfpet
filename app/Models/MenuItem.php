<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'menu_id', 'parent_id', 'label', 'url', 'linkable_type', 'linkable_id',
    'target', 'icon', 'is_highlighted', 'position',
])]
class MenuItem extends Model
{
    protected function casts(): array
    {
        return [
            'is_highlighted' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Menu, $this>
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Bagli icerik varsa adres ondan turetilir; boylece slug degisiminde
     * menu baglantilari kirilmaz.
     */
    public function resolvedUrl(): string
    {
        $linkable = $this->linkable_type === null ? null : $this->loadMissing('linkable')->linkable;

        if ($linkable !== null && method_exists($linkable, 'url')) {
            return $linkable->url();
        }

        return (string) $this->url;
    }

    /**
     * Panel formundaki "bağlantı" alanı: page:12 veya serbest URL.
     */
    public function formLink(): string
    {
        $key = match ($this->linkable_type) {
            Page::class => 'page',
            Post::class => 'post',
            ProductCategory::class => 'product_category',
            default => null,
        };

        if ($key !== null && $this->linkable_id !== null) {
            return $key.':'.$this->linkable_id;
        }

        return (string) $this->url;
    }
}
