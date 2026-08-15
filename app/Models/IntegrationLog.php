<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'channel', 'level', 'action', 'message', 'context',
    'subject_type', 'subject_id', 'was_dry_run',
])]
class IntegrationLog extends Model
{
    protected $attributes = [
        'level' => 'info',
        'was_dry_run' => false,
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'was_dry_run' => 'boolean',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function badgeClasses(): string
    {
        return match ($this->level) {
            'error' => 'bg-red-100 text-red-700',
            'warning' => 'bg-amber-100 text-amber-800',
            default => 'bg-ink-100 text-ink-600',
        };
    }
}
