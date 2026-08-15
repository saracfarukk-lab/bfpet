<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'page_key', 'label', 'url', 'strategy', 'performance_score',
    'fcp_ms', 'lcp_ms', 'cls', 'tbt_ms', 'speed_index_ms',
    'opportunities', 'error_message', 'measured_at',
])]
class PageSpeedAudit extends Model
{
    protected function casts(): array
    {
        return [
            'opportunities' => 'array',
            'cls' => 'float',
            'measured_at' => 'datetime',
            'performance_score' => 'integer',
            'fcp_ms' => 'integer',
            'lcp_ms' => 'integer',
            'tbt_ms' => 'integer',
            'speed_index_ms' => 'integer',
        ];
    }
}
