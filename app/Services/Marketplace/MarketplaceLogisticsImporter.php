<?php

declare(strict_types=1);

namespace App\Services\Marketplace;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

class MarketplaceLogisticsImporter
{
    /**
     * @return array{updated: int, skipped: int, missing: list<string>}
     */
    public function importFromCsv(UploadedFile $file): array
    {
        $path = $file->getRealPath();

        if ($path === false) {
            throw new InvalidArgumentException('CSV dosyası okunamadı.');
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new InvalidArgumentException('CSV dosyası açılamadı.');
        }

        $header = null;
        $updated = 0;
        $skipped = 0;
        $missing = [];

        while (($line = fgetcsv($handle, 0, ';')) !== false) {
            if ($header === null) {
                $header = $this->normalizeHeader($line);

                continue;
            }

            if ($this->rowEmpty($line)) {
                continue;
            }

            $row = array_combine($header, array_pad($line, count($header), ''));

            if ($row === false) {
                $skipped++;

                continue;
            }

            $sku = trim((string) ($row['sku'] ?? ''));

            if ($sku === '') {
                $skipped++;

                continue;
            }

            $product = Product::query()->where('sku', $sku)->first();

            if ($product === null) {
                $missing[] = $sku;

                continue;
            }

            $product->update(array_filter([
                'barcode' => $this->nullableString($row['barcode'] ?? null),
                'weight' => $this->nullableDecimal($row['weight'] ?? $row['weight_kg'] ?? null),
                'width' => $this->nullableDecimal($row['width'] ?? $row['width_cm'] ?? null),
                'height' => $this->nullableDecimal($row['height'] ?? $row['height_cm'] ?? null),
                'length' => $this->nullableDecimal($row['length'] ?? $row['depth'] ?? $row['depth_cm'] ?? null),
            ], fn ($value) => $value !== null));

            $updated++;
        }

        fclose($handle);

        return [
            'updated' => $updated,
            'skipped' => $skipped,
            'missing' => array_values(array_unique($missing)),
        ];
    }

    /**
     * @param  list<string|null>  $line
     * @return list<string>
     */
    private function normalizeHeader(array $line): array
    {
        return array_map(function (?string $column): string {
            $column = strtolower(trim((string) $column));
            $column = str_replace([' ', '-'], '_', $column);

            return match ($column) {
                'ean', 'gtin' => 'barcode',
                'genislik', 'width_cm' => 'width',
                'yukseklik', 'height_cm' => 'height',
                'derinlik', 'uzunluk', 'depth', 'depth_cm', 'length_cm' => 'length',
                'agirlik', 'weight_kg' => 'weight',
                default => $column,
            };
        }, $line);
    }

    /**
     * @param  list<string|null>  $line
     */
    private function rowEmpty(array $line): bool
    {
        foreach ($line as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function nullableDecimal(mixed $value): ?float
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $normalized = str_replace(',', '.', trim((string) $value));

        if (! is_numeric($normalized)) {
            return null;
        }

        return (float) $normalized;
    }
}
