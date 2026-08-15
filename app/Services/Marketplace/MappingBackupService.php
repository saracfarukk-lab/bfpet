<?php

declare(strict_types=1);

namespace App\Services\Marketplace;

use App\Enums\Marketplace;
use App\Models\MarketplaceBrandMap;
use App\Models\MarketplaceCategoryAttribute;
use App\Models\MarketplaceCategoryMap;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MappingBackupService
{
    /**
     * @return array<string, mixed>
     */
    public function export(?string $marketplace = null): array
    {
        $categoryQuery = MarketplaceCategoryMap::query()->with('category:id,name');
        $brandQuery = MarketplaceBrandMap::query()->with('brand:id,name');
        $attributeQuery = MarketplaceCategoryAttribute::query();

        if (filled($marketplace)) {
            $categoryQuery->where('marketplace', $marketplace);
            $brandQuery->where('marketplace', $marketplace);
            $attributeQuery->where('marketplace', $marketplace);
        }

        return [
            'exported_at' => now()->toIso8601String(),
            'marketplace' => $marketplace,
            'version' => 1,
            'category_maps' => $categoryQuery->get()->map(fn (MarketplaceCategoryMap $m) => [
                'product_category_id' => $m->product_category_id,
                'category_name' => $m->category?->name,
                'marketplace' => $m->marketplace->value,
                'remote_id' => $m->remote_id,
                'remote_name' => $m->remote_name,
            ])->all(),
            'brand_maps' => $brandQuery->get()->map(fn (MarketplaceBrandMap $m) => [
                'brand_id' => $m->brand_id,
                'brand_name' => $m->brand?->name,
                'marketplace' => $m->marketplace->value,
                'remote_id' => $m->remote_id,
                'remote_name' => $m->remote_name,
            ])->all(),
            'attributes' => $attributeQuery->get()->map(fn (MarketplaceCategoryAttribute $a) => [
                'marketplace' => $a->marketplace->value,
                'remote_category_id' => $a->remote_category_id,
                'attribute_remote_id' => $a->attribute_remote_id,
                'attribute_name' => $a->attribute_name,
                'value_remote_id' => $a->value_remote_id,
                'value_text' => $a->value_text,
                'is_required' => $a->is_required,
                'allows_custom_value' => $a->allows_custom_value,
            ])->all(),
        ];
    }

    /**
     * @return array{category: int, brand: int, attribute: int}
     */
    public function importFromJson(UploadedFile $file): array
    {
        $raw = file_get_contents($file->getRealPath() ?: '');

        if ($raw === false || $raw === '') {
            throw new InvalidArgumentException('JSON dosyası okunamadı.');
        }

        $payload = json_decode($raw, true);

        if (! is_array($payload)) {
            throw new InvalidArgumentException('Geçersiz JSON.');
        }

        $counts = ['category' => 0, 'brand' => 0, 'attribute' => 0];

        DB::transaction(function () use ($payload, &$counts): void {
            foreach ($payload['category_maps'] ?? [] as $row) {
                if (! is_array($row) || blank($row['product_category_id'] ?? null) || blank($row['marketplace'] ?? null)) {
                    continue;
                }

                if (! $this->validMarketplace((string) $row['marketplace'])) {
                    continue;
                }

                MarketplaceCategoryMap::query()->updateOrCreate(
                    [
                        'product_category_id' => (int) $row['product_category_id'],
                        'marketplace' => $row['marketplace'],
                    ],
                    [
                        'remote_id' => (string) ($row['remote_id'] ?? ''),
                        'remote_name' => (string) ($row['remote_name'] ?? ''),
                    ],
                );
                $counts['category']++;
            }

            foreach ($payload['brand_maps'] ?? [] as $row) {
                if (! is_array($row) || blank($row['brand_id'] ?? null) || blank($row['marketplace'] ?? null)) {
                    continue;
                }

                if (! $this->validMarketplace((string) $row['marketplace'])) {
                    continue;
                }

                MarketplaceBrandMap::query()->updateOrCreate(
                    [
                        'brand_id' => (int) $row['brand_id'],
                        'marketplace' => $row['marketplace'],
                    ],
                    [
                        'remote_id' => (string) ($row['remote_id'] ?? ''),
                        'remote_name' => (string) ($row['remote_name'] ?? ''),
                    ],
                );
                $counts['brand']++;
            }

            foreach ($payload['attributes'] ?? [] as $row) {
                if (! is_array($row) || blank($row['marketplace'] ?? null) || blank($row['attribute_remote_id'] ?? null)) {
                    continue;
                }

                if (! $this->validMarketplace((string) $row['marketplace'])) {
                    continue;
                }

                MarketplaceCategoryAttribute::query()->updateOrCreate(
                    [
                        'marketplace' => $row['marketplace'],
                        'remote_category_id' => (string) ($row['remote_category_id'] ?? ''),
                        'attribute_remote_id' => (string) $row['attribute_remote_id'],
                    ],
                    [
                        'attribute_name' => (string) ($row['attribute_name'] ?? $row['attribute_remote_id']),
                        'value_remote_id' => $row['value_remote_id'] ?? null,
                        'value_text' => $row['value_text'] ?? null,
                        'is_required' => (bool) ($row['is_required'] ?? false),
                        'allows_custom_value' => (bool) ($row['allows_custom_value'] ?? false),
                    ],
                );
                $counts['attribute']++;
            }
        });

        return $counts;
    }

    private function validMarketplace(string $value): bool
    {
        return Marketplace::tryFrom($value) !== null;
    }
}
