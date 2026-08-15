<?php

declare(strict_types=1);

namespace App\Services\Import\WordPress;

class ContentRewriter
{
    public function html(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        foreach ((array) config('kosar.import.rewrite_hosts', []) as $host) {
            $html = str_replace(rtrim((string) $host, '/'), '', $html);
        }

        foreach ((array) config('kosar.seo.content_rewrites', []) as $from => $to) {
            $html = str_replace((string) $from, (string) $to, $html);
        }

        return $html;
    }

    public function uploadsPath(?string $urlOrPath): ?string
    {
        if ($urlOrPath === null || $urlOrPath === '') {
            return null;
        }

        $value = $this->html($urlOrPath);

        if (preg_match('#wp-content/uploads/(.+)$#', $value, $match) === 1) {
            return ltrim($match[1], '/');
        }

        $value = ltrim($value, '/');

        return $value === '' ? null : $value;
    }
}
