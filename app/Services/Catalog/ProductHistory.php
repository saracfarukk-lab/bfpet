<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Collection;

/**
 * Ürün geçmişi: alan değişiklikleri + stok hareketleri zaman çizelgesi.
 */
class ProductHistory
{
    /**
     * @return list<array{
     *     at: \Illuminate\Support\Carbon|null,
     *     kind: string,
     *     title: string,
     *     actor: string,
     *     note: string|null,
     *     changes: list<array{label: string, from: string, to: string}>,
     * }>
     */
    public function timeline(Product $product, int $limit = 60): array
    {
        $logs = ActivityLog::query()
            ->where('subject_type', Product::class)
            ->where('subject_id', $product->id)
            ->whereIn('event', [
                'product.changed',
                'product.created',
                'product.duplicated',
                'product.gallery.detached',
                'inventory.adjust',
            ])
            ->latest('id')
            ->limit($limit)
            ->get();

        $movements = StockMovement::query()
            ->with('user:id,name')
            ->where('product_id', $product->id)
            ->latest('id')
            ->limit($limit)
            ->get();

        $items = collect();

        foreach ($logs as $log) {
            /** @var ActivityLog $log */
            $changes = [];
            foreach (($log->properties['changes'] ?? []) as $change) {
                if (is_array($change) && isset($change['label'], $change['from'], $change['to'])) {
                    $changes[] = [
                        'label' => (string) $change['label'],
                        'from' => (string) $change['from'],
                        'to' => (string) $change['to'],
                    ];
                }
            }

            $items->push([
                'at' => $log->created_at,
                'kind' => 'activity',
                'title' => $log->description,
                'actor' => $log->user_name ?: 'Sistem',
                'note' => isset($log->properties['source'])
                    ? 'Kaynak: '.$this->sourceLabel((string) $log->properties['source'])
                    : null,
                'changes' => $changes,
                'sort' => $log->id + 1_000_000_000_000,
            ]);
        }

        foreach ($movements as $movement) {
            /** @var StockMovement $movement */
            $sign = $movement->quantity_change > 0 ? '+' : '';
            $items->push([
                'at' => $movement->created_at,
                'kind' => 'stock',
                'title' => "Stok hareketi ({$movement->reason}): {$sign}{$movement->quantity_change} → {$movement->quantity_after}",
                'actor' => $movement->user?->name ?: 'Sistem',
                'note' => $movement->note,
                'changes' => [],
                'sort' => $movement->id,
            ]);
        }

        return $items
            ->sortByDesc(fn (array $row) => [$row['at']?->timestamp ?? 0, $row['sort']])
            ->take($limit)
            ->values()
            ->map(fn (array $row): array => [
                'at' => $row['at'],
                'kind' => $row['kind'],
                'title' => $row['title'],
                'actor' => $row['actor'],
                'note' => $row['note'],
                'changes' => $row['changes'],
            ])
            ->all();
    }

    /**
     * @return Collection<int, ActivityLog>
     */
    public function recentChanges(Product $product, int $limit = 8): Collection
    {
        return ActivityLog::query()
            ->where('subject_type', Product::class)
            ->where('subject_id', $product->id)
            ->where('event', 'product.changed')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    private function sourceLabel(string $source): string
    {
        return match ($source) {
            'form' => 'Ürün formu',
            'bulk' => 'Toplu güncelleme',
            'import' => 'CSV içe aktarma',
            'inventory' => 'Stok paneli',
            default => $source,
        };
    }
}
