<?php

declare(strict_types=1);

namespace App\Support\Settings;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Kaydedilmemiş vitrin ayarlarını cookie + session ile önizler.
 *
 * Tam metin session’da tutulur (textarea boyutu); cookie bayrağı + kısa özet
 * vitrin banner’ı ve middleware için kullanılır.
 */
final class StorefrontPreview
{
    public const COOKIE = 'kg_settings_preview';

    public const SESSION_KEY = 'preview_settings';

    private const COOKIE_MINUTES = 120;

    private const VALUE_MAX_LENGTH = 800;

    /**
     * @param  array<string, mixed>  $values  compound keys: group.key => value
     */
    public static function start(array $values): void
    {
        $sanitized = self::sanitize($values);

        session([self::SESSION_KEY => $sanitized]);

        $cookiePayload = json_encode([
            'active' => true,
            'values' => self::cookieSafeSubset($sanitized),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        Cookie::queue(cookie(
            self::COOKIE,
            $cookiePayload === false ? '{"active":true,"values":{}}' : $cookiePayload,
            self::COOKIE_MINUTES,
            '/',
            null,
            false,
            false,
            false,
            'lax',
        ));
    }

    public static function stop(): void
    {
        session()->forget(self::SESSION_KEY);
        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    public static function active(?Request $request = null): bool
    {
        return self::values($request) !== null;
    }

    /**
     * @return array<string, mixed>|null  compound keys
     */
    public static function values(?Request $request = null): ?array
    {
        $request ??= request();

        $fromSession = session(self::SESSION_KEY);

        if (is_array($fromSession) && $fromSession !== []) {
            return $fromSession;
        }

        $raw = $request->cookie(self::COOKIE);

        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded) || empty($decoded['active'])) {
            return null;
        }

        $values = $decoded['values'] ?? [];

        return is_array($values) && $values !== [] ? $values : ['_active' => true];
    }

    /**
     * Catalog alanlarından request input’unu compound map’e çevirir.
     *
     * @return array<string, mixed>
     */
    public static function collectFromRequest(Request $request): array
    {
        $values = [];

        foreach (Catalog::fields() as $field) {
            $groupValues = (array) $request->input($field['group'], []);

            if (! array_key_exists($field['key'], $groupValues)) {
                continue;
            }

            $value = $field['type'] === 'checkbox'
                ? $request->boolean($field['group'].'.'.$field['key'])
                : $groupValues[$field['key']];

            if ($field['cast'] === 'float' && $value === '') {
                $value = 0;
            }

            if ($field['cast'] === 'bool') {
                $value = (bool) $value;
            }

            $compound = $field['group'].'.'.$field['key'];

            if ($value === null || $value === '') {
                continue;
            }

            $values[$compound] = $value;
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function sanitize(array $values): array
    {
        $allowed = [];

        foreach (Catalog::fields() as $field) {
            $compound = $field['group'].'.'.$field['key'];
            $allowed[$compound] = $field;
        }

        $out = [];

        foreach ($values as $compound => $value) {
            if (! isset($allowed[$compound])) {
                continue;
            }

            $field = $allowed[$compound];

            if ($field['cast'] === 'bool') {
                $out[$compound] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                continue;
            }

            if ($field['cast'] === 'float') {
                $out[$compound] = is_numeric($value) ? (float) $value : 0.0;
                continue;
            }

            $string = mb_substr(trim((string) $value), 0, 4000);

            if ($string === '') {
                continue;
            }

            $out[$compound] = $string;
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function cookieSafeSubset(array $values): array
    {
        $subset = [];

        foreach ($values as $key => $value) {
            if (is_bool($value) || is_int($value) || is_float($value)) {
                $subset[$key] = $value;
                continue;
            }

            $subset[$key] = mb_substr((string) $value, 0, self::VALUE_MAX_LENGTH);
        }

        $encoded = json_encode($subset, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($encoded !== false && strlen($encoded) <= 2800) {
            return $subset;
        }

        // Cookie limiti aşılırsa yalnızca kısa metin alanlarını bırak.
        $short = [];

        foreach (Catalog::fields() as $field) {
            if ($field['type'] === 'textarea') {
                continue;
            }

            $compound = $field['group'].'.'.$field['key'];

            if (array_key_exists($compound, $subset)) {
                $short[$compound] = $subset[$compound];
            }
        }

        return $short;
    }
}
