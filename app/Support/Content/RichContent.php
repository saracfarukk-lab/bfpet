<?php

declare(strict_types=1);

namespace App\Support\Content;

use Illuminate\Support\Str;

final class RichContent
{
    private const ALLOWED_TAGS = '<p><br><h2><h3><ul><ol><li><strong><b><em><i><a>';

    public static function plainText(?string $content): string
    {
        if ($content === null || trim($content) === '') {
            return '';
        }

        $text = strip_tags($content);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    public static function normalize(?string $content): ?string
    {
        if ($content === null) {
            return null;
        }

        $content = trim($content);

        if ($content === '') {
            return '';
        }

        $cleaned = strip_tags($content, self::ALLOWED_TAGS);

        return trim($cleaned) === '' ? '' : $cleaned;
    }

    public static function excerpt(?string $content, int $limit = 160): string
    {
        return Str::limit(self::plainText($content), $limit);
    }
}
