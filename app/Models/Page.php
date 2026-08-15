<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\HasMedia;
use App\Models\Concerns\HasSeoMeta;
use App\Models\Concerns\HasUrlMap;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'parent_id', 'title', 'slug', 'content', 'excerpt', 'template', 'status',
    'featured_media_id', 'position', 'legacy_wp_id', 'published_at',
])]
class Page extends Model
{
    use HasFactory, HasMedia, HasSeoMeta, HasUrlMap, SoftDeletes;

    protected $attributes = [
        'status' => 'draft',
        'template' => 'default',
        'position' => 0,
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
        ];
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
     * @return BelongsTo<Media, $this>
     */
    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_media_id');
    }

    /**
     * Sayfalar kok seviyeden yayinlanir: /hakkimizda/, /vantilator/
     * Alt sayfalar ust sayfanin yolunu miras alir.
     */
    public function canonicalPath(): string
    {
        $segments = [$this->slug];

        // Kayit sirasinda da calistigi icin iliski tembel yuklenmez;
        // zincir acik sorgularla yukari dogru yurutulur.
        for ($parent = $this->parent()->getResults(); $parent !== null; $parent = $parent->parent()->getResults()) {
            array_unshift($segments, $parent->slug);
        }

        return '/'.implode('/', $segments).'/';
    }

    public function url(): string
    {
        return $this->canonicalPath();
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', ContentStatus::Published)
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }
}
