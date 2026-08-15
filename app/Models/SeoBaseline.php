<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Bir URL'in belirli bir anlik goruntudeki SEO sinyalleri.
 * 'live' = kosargrup.com, 'laravel' = yeni uygulama.
 */
#[Fillable([
    'snapshot', 'path', 'http_status', 'final_http_status', 'final_url', 'redirect_count',
    'redirect_error', 'title', 'meta_description',
    'h1', 'h1_count', 'canonical', 'robots', 'open_graph', 'schema_types',
    'schema_raw', 'breadcrumb', 'internal_links', 'images', 'captured_at',
])]
class SeoBaseline extends Model
{
    public const SNAPSHOT_LIVE = 'live';

    public const SNAPSHOT_LARAVEL = 'laravel';

    protected function casts(): array
    {
        return [
            'open_graph' => 'array',
            'schema_types' => 'array',
            'schema_raw' => 'array',
            'breadcrumb' => 'array',
            'internal_links' => 'array',
            'images' => 'array',
            'captured_at' => 'datetime',
            'http_status' => 'integer',
            'final_http_status' => 'integer',
            'redirect_count' => 'integer',
            'h1_count' => 'integer',
        ];
    }

    /**
     * Iki anlik goruntu arasindaki alan farklari.
     *
     * @return array<string, array{live: mixed, laravel: mixed}>
     */
    public function diff(self $other): array
    {
        $fields = [
            'http_status', 'title', 'meta_description', 'h1', 'h1_count',
            'canonical', 'robots', 'schema_types',
        ];

        $differences = [];

        foreach ($fields as $field) {
            if ($this->{$field} != $other->{$field}) {
                $differences[$field] = [
                    'live' => $this->{$field},
                    'laravel' => $other->{$field},
                ];
            }
        }

        return $differences;
    }
}
