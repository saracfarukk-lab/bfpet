<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'source_path', 'target_path', 'status_code', 'is_regex',
    'is_active', 'position', 'source', 'notes',
])]
class Redirect extends Model
{
    protected $attributes = [
        'is_regex' => false,
        'is_active' => true,
        'status_code' => 301,
        'position' => 0,
        'hits' => 0,
    ];

    protected function casts(): array
    {
        return [
            'is_regex' => 'boolean',
            'is_active' => 'boolean',
            'status_code' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function recordHit(): void
    {
        $this->forceFill([
            'hits' => $this->hits + 1,
            'last_hit_at' => now(),
        ])->saveQuietly();
    }

    /**
     * Regex kurallarinda $1, $2 gibi geri referanslari cozer.
     */
    public function resolveTarget(string $path): ?string
    {
        if ($this->target_path === null) {
            return null;
        }

        if (! $this->is_regex) {
            return $this->target_path;
        }

        $replaced = preg_replace($this->source_path, $this->target_path, $path);

        return $replaced === null ? $this->target_path : $replaced;
    }

    public function matches(string $path): bool
    {
        if ($this->is_regex) {
            return @preg_match($this->source_path, $path) === 1;
        }

        return $this->source_path === $path;
    }
}
