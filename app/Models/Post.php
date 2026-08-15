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
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'title', 'slug', 'excerpt', 'content', 'status', 'featured_media_id',
    'author_id', 'author_name', 'reading_minutes', 'legacy_wp_id', 'published_at',
])]
class Post extends Model
{
    use HasFactory, HasMedia, HasSeoMeta, HasUrlMap, SoftDeletes;

    protected $attributes = [
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'reading_minutes' => 'integer',
        ];
    }

    /**
     * @return BelongsToMany<PostCategory, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(PostCategory::class);
    }

    /**
     * @return BelongsToMany<PostTag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(PostTag::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_media_id');
    }

    /**
     * Blog yazilari kok seviyeden yayinlanir; /blog/ oneki yoktur.
     */
    public function canonicalPath(): string
    {
        return '/'.$this->slug.'/';
    }

    public function url(): string
    {
        return $this->canonicalPath();
    }

    /**
     * Kaynakta editoryel icerik Organization'a atfediliyordu.
     */
    public function displayAuthor(): string
    {
        if ($this->author_name !== null && $this->author_name !== '') {
            return $this->author_name;
        }

        return $this->loadMissing('author')->author?->name
            ?: (string) config('kosar.site.organization_name');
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
