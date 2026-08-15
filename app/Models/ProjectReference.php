<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable([
    'title', 'slug', 'client', 'location', 'summary', 'body',
    'cover_url', 'is_published', 'position',
])]
class ProjectReference extends Model
{
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'position' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            if ($model->slug === null || $model->slug === '') {
                $model->slug = Str::slug($model->title);
            }
        });
    }
}
