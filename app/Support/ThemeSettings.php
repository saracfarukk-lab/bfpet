<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Vitrin/panel tema token'lari. Yalnizca CSS degiskenleri; Blade siniflari yeniden yazilmaz.
 */
final class ThemeSettings
{
    public const GROUP = 'theme';

    public const PREVIEW_COOKIE = 'kg_theme_preview';

    public const CUSTOM_CSS_MAX_LENGTH = 12000;

    public const BACKUP_LIMIT = 12;

    public const KEYS = ['brand', 'accent', 'radius', 'font', 'custom_css'];

    public const DEFAULTS = [
        'brand' => '#101044',
        'accent' => '#2563eb',
        'radius' => '16',
        'font' => 'inter',
        'custom_css' => '',
    ];

    public const FONTS = [
        'inter' => [
            'label' => 'Inter',
            'family' => "'Inter', ui-sans-serif, system-ui, sans-serif",
            'google' => 'Inter:wght@400;500;600;700',
        ],
        'source_sans' => [
            'label' => 'Source Sans 3',
            'family' => "'Source Sans 3', ui-sans-serif, system-ui, sans-serif",
            'google' => 'Source+Sans+3:wght@400;500;600;700',
        ],
        'dm_sans' => [
            'label' => 'DM Sans',
            'family' => "'DM Sans', ui-sans-serif, system-ui, sans-serif",
            'google' => 'DM+Sans:wght@400;500;600;700',
        ],
        'manrope' => [
            'label' => 'Manrope',
            'family' => "'Manrope', ui-sans-serif, system-ui, sans-serif",
            'google' => 'Manrope:wght@400;500;600;700',
        ],
    ];

    public const PRESETS = [
        'kosar_navy' => [
            'name' => 'Koşar Lacivert',
            'description' => 'Varsayılan marka lacivertı ve dengeli köşeler.',
            'values' => [
                'brand' => '#101044',
                'accent' => '#2563eb',
                'radius' => '16',
                'font' => 'inter',
            ],
        ],
        'technical_blue' => [
            'name' => 'Teknik Mavi',
            'description' => 'Daha teknik bir mavi palet, keskin köşeler.',
            'values' => [
                'brand' => '#164e75',
                'accent' => '#0ea5e9',
                'radius' => '8',
                'font' => 'source_sans',
            ],
        ],
        'graphite' => [
            'name' => 'Kurumsal Grafit',
            'description' => 'Nötr grafit tonları, yumuşak köşeler.',
            'values' => [
                'brand' => '#243244',
                'accent' => '#64748b',
                'radius' => '12',
                'font' => 'dm_sans',
            ],
        ],
        'soft_corporate' => [
            'name' => 'Yumuşak Kurumsal',
            'description' => 'Marka lacivertı, geniş köşeler ve Manrope.',
            'values' => [
                'brand' => '#101044',
                'accent' => '#1d4ed8',
                'radius' => '20',
                'font' => 'manrope',
            ],
        ],
    ];

    /**
     * @return array{brand: string, accent: string, radius: string, font: string, custom_css: string}
     */
    public static function defaults(): array
    {
        return self::DEFAULTS;
    }

    /**
     * @return array{brand: string, accent: string, radius: string, font: string, custom_css: string}
     */
    public static function published(): array
    {
        $values = self::DEFAULTS;

        foreach (self::KEYS as $key) {
            $raw = Setting::query()
                ->where('group', self::GROUP)
                ->where('key', $key)
                ->value('value');

            if ($raw !== null && $raw !== '') {
                $values[$key] = (string) $raw;
            }
        }

        return self::sanitize($values);
    }

    /**
     * Yayin + istege bagli onizleme cookie birlesimi.
     *
     * @return array{brand: string, accent: string, radius: string, font: string, custom_css: string, preview: bool}
     */
    public static function effective(?Request $request = null): array
    {
        $published = self::published();
        $preview = self::previewValues($request);

        if ($preview === null) {
            return [...$published, 'preview' => false];
        }

        return [...self::sanitize(array_merge($published, $preview)), 'preview' => true];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{brand: string, accent: string, radius: string, font: string, custom_css: string}
     */
    public static function sanitize(array $input): array
    {
        $brand = self::sanitizeHex($input['brand'] ?? self::DEFAULTS['brand'], self::DEFAULTS['brand']);
        $accent = self::sanitizeHex($input['accent'] ?? self::DEFAULTS['accent'], self::DEFAULTS['accent']);
        $radius = (string) max(0, min(24, (int) ($input['radius'] ?? self::DEFAULTS['radius'])));
        $font = (string) ($input['font'] ?? self::DEFAULTS['font']);
        if (! array_key_exists($font, self::FONTS)) {
            $font = self::DEFAULTS['font'];
        }

        return [
            'brand' => $brand,
            'accent' => $accent,
            'radius' => $radius,
            'font' => $font,
            'custom_css' => self::sanitizeCustomCss($input['custom_css'] ?? ''),
        ];
    }

    public static function put(array $values): void
    {
        $values = self::sanitize($values);

        foreach ($values as $key => $value) {
            $setting = Setting::query()->firstOrNew(['group' => self::GROUP, 'key' => $key]);
            $setting->cast = 'string';
            $setting->is_encrypted = false;
            $setting->setTypedValue($value);
            $setting->save();
        }
    }

    /**
     * @return array<string, string>
     */
    public static function cssVariables(array $values): array
    {
        $values = self::sanitize($values);
        $r = (int) $values['radius'];
        $sm = max(4, $r - 4);
        $lg = min(32, $r + 4);
        $xl = max(32, (int) round($r * 3.5));
        $font = self::FONTS[$values['font']]['family'];

        return [
            '--color-brand' => $values['brand'],
            '--color-accent' => $values['accent'],
            '--color-announcement' => $values['brand'],
            '--color-footer' => $values['brand'],
            '--color-brand-600' => $values['brand'],
            '--color-brand-500' => $values['accent'],
            '--radius-theme' => $r.'px',
            '--radius-theme-sm' => $sm.'px',
            '--radius-theme-base' => $r.'px',
            '--radius-theme-lg' => $lg.'px',
            '--radius-theme-xl' => $xl.'px',
            '--font-sans' => $font,
        ];
    }

    public static function inlineStyle(array $values): string
    {
        return collect(self::cssVariables($values))
            ->map(fn (string $value, string $key) => $key.': '.$value)
            ->implode('; ');
    }

    public static function googleFontsUrl(array $values): string
    {
        $values = self::sanitize($values);
        $spec = self::FONTS[$values['font']]['google'] ?? self::FONTS['inter']['google'];

        return 'https://fonts.googleapis.com/css2?family='.$spec.'&display=swap';
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function previewValues(?Request $request = null): ?array
    {
        $request ??= request();
        $raw = $request->cookie(self::PREVIEW_COOKIE);

        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    public static function queuePreviewCookie(array $values): void
    {
        $payload = json_encode(self::sanitize($values), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        Cookie::queue(cookie(
            self::PREVIEW_COOKIE,
            $payload === false ? '{}' : $payload,
            120,
            '/',
            null,
            false,
            false,
            false,
            'lax',
        ));
    }

    public static function queueClearPreviewCookie(): void
    {
        Cookie::queue(Cookie::forget(self::PREVIEW_COOKIE));
    }

    public static function sanitizeCustomCss(?string $css): string
    {
        $css = trim((string) $css);
        $css = mb_substr($css, 0, self::CUSTOM_CSS_MAX_LENGTH);

        $blocked = [
            '#</?\s*style[^>]*>#i',
            '#</?\s*script[^>]*>#i',
            '#@import\b[^;]*;?#i',
            '#expression\s*\([^)]*\)#i',
            '#javascript\s*:#i',
            '#behavior\s*:#i',
            '#-moz-binding\s*:#i',
        ];

        return trim(preg_replace($blocked, '', $css) ?? '');
    }

    public static function sanitizeHex(mixed $value, string $fallback): string
    {
        $value = strtoupper(trim((string) $value));

        if (preg_match('/^#[0-9A-F]{6}$/', $value) === 1) {
            return $value;
        }

        if (preg_match('/^[0-9A-F]{6}$/', $value) === 1) {
            return '#'.$value;
        }

        return strtoupper($fallback);
    }

    /**
     * @return array<string, string>
     */
    public static function presetValues(string $preset): array
    {
        $values = self::PRESETS[$preset]['values'] ?? null;
        $published = self::published();

        return self::sanitize(array_merge($published, is_array($values) ? $values : []));
    }

    public static function presetName(string $preset): string
    {
        return (string) (self::PRESETS[$preset]['name'] ?? 'Tema');
    }

    /**
     * @return list<array{id: string, name: string, created_at: string, values: array<string, string>}>
     */
    public static function backups(): array
    {
        $raw = Setting::query()
            ->where('group', self::GROUP)
            ->where('key', 'backups_json')
            ->value('value');

        $decoded = json_decode((string) ($raw ?? '[]'), true);
        if (! is_array($decoded)) {
            return [];
        }

        return collect($decoded)
            ->filter(fn ($backup) => is_array($backup) && isset($backup['id'], $backup['values']) && is_array($backup['values']))
            ->map(fn (array $backup): array => [
                'id' => (string) $backup['id'],
                'name' => (string) ($backup['name'] ?? 'Tema yedeği'),
                'created_at' => (string) ($backup['created_at'] ?? now()->toDateTimeString()),
                'values' => self::sanitize($backup['values']),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{id: string, name: string, created_at: string, values: array<string, string>}
     */
    public static function createBackup(?string $name = null): array
    {
        $backup = [
            'id' => 'theme_'.Str::lower(Str::random(12)),
            'name' => mb_substr(trim((string) $name) !== '' ? trim((string) $name) : 'Tema yedeği', 0, 80),
            'created_at' => now()->toDateTimeString(),
            'values' => self::published(),
        ];

        $backups = array_slice([$backup, ...self::backups()], 0, self::BACKUP_LIMIT);
        self::saveBackups($backups);

        return $backup;
    }

    public static function restoreBackup(string $id): bool
    {
        $backup = collect(self::backups())->firstWhere('id', $id);
        if (! is_array($backup)) {
            return false;
        }

        self::createBackup('Geri yükleme öncesi otomatik yedek');
        self::put($backup['values']);

        return true;
    }

    public static function deleteBackup(string $id): bool
    {
        $backups = self::backups();
        $remaining = array_values(array_filter($backups, fn (array $backup): bool => $backup['id'] !== $id));

        if (count($remaining) === count($backups)) {
            return false;
        }

        self::saveBackups($remaining);

        return true;
    }

    public static function resetToDefaults(): void
    {
        self::put(self::DEFAULTS);
    }

    /**
     * @param  list<array{id: string, name: string, created_at: string, values: array<string, string>}>  $backups
     */
    private static function saveBackups(array $backups): void
    {
        $setting = Setting::query()->firstOrNew(['group' => self::GROUP, 'key' => 'backups_json']);
        $setting->cast = 'string';
        $setting->is_encrypted = false;
        $setting->setTypedValue(json_encode($backups, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $setting->save();
    }
}
