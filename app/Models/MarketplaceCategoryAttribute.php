<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Marketplace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'marketplace', 'remote_category_id', 'attribute_remote_id', 'attribute_name',
    'value_remote_id', 'value_text', 'is_required', 'allows_custom_value',
])]
class MarketplaceCategoryAttribute extends Model
{
    protected $attributes = [
        'is_required' => false,
        'allows_custom_value' => false,
    ];

    protected function casts(): array
    {
        return [
            'marketplace' => Marketplace::class,
            'is_required' => 'boolean',
            'allows_custom_value' => 'boolean',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeRequired(Builder $query): void
    {
        $query->where('is_required', true);
    }

    public function hasDefaultValue(): bool
    {
        return filled($this->value_remote_id) || filled($this->value_text);
    }
}
