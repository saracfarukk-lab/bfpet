<?php

declare(strict_types=1);

namespace App\Support\Seo;

use App\Support\Content\RichContent;
use Illuminate\Support\Str;

/**
 * API anahtarı olmadan çalışan yerel meta önerisi.
 */
final class MetaSuggestion
{
    /**
     * @param  array<string, mixed>  $context
     * @return array{meta_title: string, meta_description: string}
     */
    public static function suggest(string $type, array $context): array
    {
        $site = (string) config('kosar.site.organization_name', config('app.name'));
        $name = self::primaryName($type, $context);

        return [
            'meta_title' => self::metaTitle($name, $site),
            'meta_description' => self::metaDescription($type, $context, $name, $site),
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private static function primaryName(string $type, array $context): string
    {
        return match ($type) {
            'blog', 'page' => trim((string) ($context['title'] ?? $context['name'] ?? '')),
            default => trim((string) ($context['name'] ?? $context['title'] ?? '')),
        };
    }

    private static function metaTitle(string $name, string $site): string
    {
        if ($name === '') {
            return Str::limit($site, 60, '');
        }

        $suffix = ' | '.$site;
        $maxName = max(20, 60 - mb_strlen($suffix));
        $title = Str::limit($name, $maxName, '');

        if (mb_strlen($title.$suffix) <= 65) {
            return $title.$suffix;
        }

        return Str::limit($title, 60, '');
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private static function metaDescription(string $type, array $context, string $name, string $site): string
    {
        foreach (['short_description', 'excerpt', 'description', 'content'] as $key) {
            $plain = RichContent::plainText((string) ($context[$key] ?? ''));
            if (mb_strlen($plain) >= 80) {
                return Str::limit($plain, 160, '');
            }
        }

        $brand = trim((string) ($context['brand_name'] ?? ''));
        $extra = $brand !== '' ? " {$brand} markasıyla" : '';

        $sentence = match ($type) {
            'product' => "{$name}{$extra} — {$site} online mağazasında uygun fiyat, hızlı kargo ve güvenli ödeme.",
            'category' => "{$name} kategorisinde{$extra} geniş ürün seçeneği. {$site} ile güvenle alışveriş yapın.",
            'brand' => "{$name} ürünleri {$site} güvencesiyle. Güncel fiyat ve stok için hemen inceleyin.",
            'blog' => "{$name} — {$site} blogunda pratik bilgi ve rehber içerikler.",
            'page' => "{$name} sayfası · {$site}.",
            default => "{$name} — {$site}.",
        };

        return Str::limit($sentence, 160, '');
    }
}
