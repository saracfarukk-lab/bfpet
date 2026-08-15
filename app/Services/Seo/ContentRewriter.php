<?php

declare(strict_types=1);

namespace App\Services\Seo;

final class ContentRewriter
{
    public static function html(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        $map = config('kosar.seo.content_rewrites', []);

        $rewritten = $html;

        if ($map !== []) {
            $rewritten = str_replace(array_keys($map), array_values($map), $html);

            $sanayi = '/urun-kategori/vantilator/sanayi-tipi-vantilator/';
            $token = "\0KOSAR_SANAYI_CAT\0";

            $rewritten = str_ireplace($sanayi, $token, $rewritten);
            $rewritten = str_ireplace('/sanayi-tipi-vantilator/', $sanayi, $rewritten);
            $rewritten = str_ireplace('/sanayi-tipi-vantilator"', $sanayi.'"', $rewritten);
            $rewritten = str_ireplace("/sanayi-tipi-vantilator'", $sanayi."'", $rewritten);
            $rewritten = str_replace($token, $sanayi, $rewritten);
        }

        return self::demoteBodyHeadings($rewritten);
    }

    /**
     * Sablon zaten tek H1 verir; icerikteki H1'ler ikinci baslik olmasin.
     */
    private static function demoteBodyHeadings(string $html): string
    {
        $html = preg_replace('/<h1(\s|>)/i', '<h2$1', $html) ?? $html;

        return preg_replace('/<\/h1>/i', '</h2>', $html) ?? $html;
    }
}
