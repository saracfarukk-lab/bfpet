<?php

declare(strict_types=1);

namespace App\Support\Admin;

use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Ürün formu SEO kontrol listesi — canlı UI + sunucu ilk değer.
 * Google skoru değildir; panel tamamlama göstergesidir.
 */
final class ProductSeoScore
{
    /**
     * @param  array<string, mixed>  $input  Form snapshot (old/input)
     * @return array{
     *     score: int,
     *     max: int,
     *     grade: string,
     *     tone: string,
     *     checks: list<array{id: string, label: string, ok: bool, weight: int, hint: string}>
     * }
     */
    public static function analyze(?Product $product = null, array $input = []): array
    {
        $name = trim((string) ($input['name'] ?? $product?->name ?? ''));
        $seoTitle = trim((string) (data_get($input, 'seo.title') ?? $product?->seo()?->title ?? ''));
        $title = $seoTitle !== '' ? $seoTitle : $name;
        $description = trim((string) (data_get($input, 'seo.description') ?? $product?->seo()?->description ?? ''));
        $focus = mb_strtolower(trim((string) (data_get($input, 'seo.focus_keyword') ?? $product?->seo()?->focus_keyword ?? '')));
        $short = trim((string) ($input['short_description'] ?? $product?->short_description ?? ''));
        $body = trim((string) ($input['description'] ?? $product?->description ?? ''));
        $sku = trim((string) ($input['sku'] ?? $product?->sku ?? ''));
        $barcode = trim((string) ($input['barcode'] ?? $product?->barcode ?? ''));
        $featured = array_key_exists('featured_media_id', $input)
            ? filled($input['featured_media_id'])
            : ($product?->exists && $product->featuredImage() !== null);
        $ogImage = data_get($input, 'seo') !== null
            ? filled(data_get($input, 'seo.og_image_media_id'))
            : filled($product?->seo()?->og_image_media_id);
        $categories = array_key_exists('categories', $input)
            ? ($input['categories'] ?? [])
            : ($product?->exists ? $product->categories->pluck('id')->all() : []);
        $hasCategory = is_array($categories) && count(array_filter($categories)) > 0;
        $indexable = data_get($input, 'seo') !== null
            ? filter_var(data_get($input, 'seo.is_indexable', true), FILTER_VALIDATE_BOOLEAN)
            : (bool) ($product?->seo()?->is_indexable ?? true);

        $titleLen = mb_strlen($title);
        $descLen = mb_strlen($description);
        $bodyPlain = trim(preg_replace('/\s+/u', ' ', strip_tags($body)) ?? '');
        $bodyWords = $bodyPlain === '' ? 0 : count(preg_split('/\s+/u', $bodyPlain) ?: []);
        $titleLower = mb_strtolower($title);
        $descLower = mb_strtolower($description.' '.$short);

        $checks = [
            [
                'id' => 'title',
                'label' => 'Meta / ürün başlığı',
                'ok' => $title !== '' && $titleLen >= 20 && $titleLen <= 70,
                'weight' => 12,
                'hint' => $title === ''
                    ? 'Başlık girin'
                    : ($titleLen < 20 ? 'Başlık çok kısa (20–70 karakter)' : ($titleLen > 70 ? 'Başlık uzun (≤70 önerilir)' : 'Tamam')),
            ],
            [
                'id' => 'description',
                'label' => 'Meta açıklama',
                'ok' => $description !== '' && $descLen >= 70 && $descLen <= 165,
                'weight' => 15,
                'hint' => $description === ''
                    ? 'Meta açıklama eksik'
                    : ($descLen < 70 ? 'Açıklama kısa (70–165 karakter)' : ($descLen > 165 ? 'Açıklama uzun' : 'Tamam')),
            ],
            [
                'id' => 'focus',
                'label' => 'Odak anahtar kelime',
                'ok' => $focus !== '',
                'weight' => 10,
                'hint' => $focus === '' ? 'Odak kelime ekleyin' : 'Tamam',
            ],
            [
                'id' => 'focus_title',
                'label' => 'Anahtar kelime başlıkta',
                'ok' => $focus !== '' && Str::contains($titleLower, $focus),
                'weight' => 8,
                'hint' => $focus === '' ? 'Önce odak kelime' : (Str::contains($titleLower, $focus) ? 'Tamam' : 'Odak kelimeyi başlığa ekleyin'),
            ],
            [
                'id' => 'focus_desc',
                'label' => 'Anahtar kelime açıklamada',
                'ok' => $focus !== '' && Str::contains($descLower, $focus),
                'weight' => 8,
                'hint' => $focus === '' ? 'Önce odak kelime' : (Str::contains($descLower, $focus) ? 'Tamam' : 'Odak kelimeyi açıklamaya ekleyin'),
            ],
            [
                'id' => 'image',
                'label' => 'Ürün / paylaşım görseli',
                'ok' => $featured || $ogImage,
                'weight' => 12,
                'hint' => ($featured || $ogImage) ? 'Tamam' : 'Öne çıkan veya OG görseli ekleyin',
            ],
            [
                'id' => 'short',
                'label' => 'Kısa açıklama',
                'ok' => mb_strlen($short) >= 40,
                'weight' => 8,
                'hint' => mb_strlen($short) >= 40 ? 'Tamam' : 'Kısa açıklama zayıf / eksik',
            ],
            [
                'id' => 'content',
                'label' => 'Ürün içeriği',
                'ok' => $bodyWords >= 80,
                'weight' => 12,
                'hint' => $bodyWords >= 80 ? 'Tamam' : "İçerik kısa (~{$bodyWords}/80 kelime)",
            ],
            [
                'id' => 'category',
                'label' => 'Kategori',
                'ok' => $hasCategory,
                'weight' => 8,
                'hint' => $hasCategory ? 'Tamam' : 'En az bir kategori seçin',
            ],
            [
                'id' => 'sku',
                'label' => 'SKU',
                'ok' => $sku !== '',
                'weight' => 4,
                'hint' => $sku !== '' ? 'Tamam' : 'SKU önerilir',
            ],
            [
                'id' => 'barcode',
                'label' => 'Barkod (GTIN)',
                'ok' => $barcode !== '',
                'weight' => 3,
                'hint' => $barcode !== '' ? 'Tamam' : 'Barkod Merchant için faydalı',
            ],
        ];

        if (! $indexable) {
            $checks[] = [
                'id' => 'indexable',
                'label' => 'İndekslenebilir',
                'ok' => false,
                'weight' => 0,
                'hint' => 'noindex açık — arama dışı',
            ];
        }

        $earned = 0;
        $max = 0;
        foreach ($checks as $check) {
            $max += $check['weight'];
            if ($check['ok']) {
                $earned += $check['weight'];
            }
        }

        $score = $max > 0 ? (int) round(($earned / $max) * 100) : 0;
        [$grade, $tone] = match (true) {
            $score >= 85 => ['İyi', 'ok'],
            $score >= 60 => ['Orta', 'warn'],
            default => ['Zayıf', 'bad'],
        };

        return [
            'score' => $score,
            'max' => 100,
            'grade' => $grade,
            'tone' => $tone,
            'checks' => $checks,
        ];
    }
}
