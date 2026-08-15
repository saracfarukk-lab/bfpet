<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'title', 'description', 'canonical', 'is_indexable', 'is_followable',
    'robots_advanced', 'og_title', 'og_description', 'og_image_media_id',
    'twitter_card', 'breadcrumb_title', 'focus_keyword',
    'schema_override', 'schema_additional',
])]
class SeoMeta extends Model
{
    protected $table = 'seo_meta';

    protected $attributes = [
        'is_indexable' => true,
        'is_followable' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_indexable' => 'boolean',
            'is_followable' => 'boolean',
            'robots_advanced' => 'array',
            'schema_override' => 'array',
            'schema_additional' => 'array',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_image_media_id');
    }

    /**
     * robots meta etiketi degeri: "index, follow, max-snippet:-1"
     */
    public function robotsDirective(): string
    {
        $directives = [
            $this->is_indexable ? 'index' : 'noindex',
            $this->is_followable ? 'follow' : 'nofollow',
        ];

        foreach ($this->robots_advanced ?? [] as $key => $value) {
            $directives[] = is_int($key) ? (string) $value : "{$key}:{$value}";
        }

        return implode(', ', $directives);
    }
}
