<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasSeoMeta;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'parent_id', 'name', 'slug', 'description', 'long_description', 'heading',
    'image_media_id', 'position', 'is_visible', 'legacy_term_id',
])]
class ProductCategory extends Model
{
    use HasFactory, HasSeoMeta;

    protected $attributes = [
        'depth' => 0,
        'position' => 0,
        'is_visible' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'depth' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // path ve depth her zaman agac yapisindan turetilir; elle yazilmaz.
        static::saving(function (self $category): void {
            $parent = $category->parent_id !== null
                ? self::query()->find($category->parent_id)
                : null;

            $category->path = $parent !== null
                ? $parent->path.'/'.$category->slug
                : $category->slug;

            $category->depth = $parent !== null ? $parent->depth + 1 : 0;
        });

        // Ust kategorinin yolu degistiginde tum alt agac yeniden turetilir.
        static::saved(function (self $category): void {
            if ($category->wasChanged(['path', 'slug'])) {
                $category->children()->get()->each->save();
            }
        });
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
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_media_id');
    }

    /**
     * @return HasMany<MarketplaceCategoryMap, $this>
     */
    public function marketplaceMaps(): HasMany
    {
        return $this->hasMany(MarketplaceCategoryMap::class);
    }

    /**
     * /urun-kategori/vantilator/sanayi-tipi-vantilator/
     */
    public function url(): string
    {
        return '/'.config('kosar.urls.category_base').'/'.$this->path.'/';
    }

    /**
     * Kendisi dahil koke kadar olan zincir. Breadcrumb ve pazaryeri kategori
     * cozumlemesinde kullanilir.
     *
     * @return Collection<int, self>
     */
    public function ancestorsAndSelf(): Collection
    {
        $slugs = explode('/', $this->path);
        $paths = [];
        $current = '';

        foreach ($slugs as $slug) {
            $current = $current === '' ? $slug : $current.'/'.$slug;
            $paths[] = $current;
        }

        return self::query()
            ->whereIn('path', $paths)
            ->orderBy('depth')
            ->get();
    }

    /**
     * Gorunur tek H1. Kaynakta kategori sayfalarinda gizli bir ikinci H1
     * vardi; tasinmaz.
     */
    public function displayHeading(): string
    {
        return $this->heading ?: $this->name;
    }
}
