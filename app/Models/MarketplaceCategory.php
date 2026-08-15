<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Marketplace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['marketplace', 'remote_id', 'name', 'parent_remote_id', 'path', 'is_leaf', 'fetched_at'])]
class MarketplaceCategory extends Model
{
    protected function casts(): array
    {
        return [
            'marketplace' => Marketplace::class,
            'is_leaf' => 'boolean',
            'fetched_at' => 'datetime',
        ];
    }
}
