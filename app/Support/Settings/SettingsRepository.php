<?php

declare(strict_types=1);

namespace App\Support\Settings;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Panelden yonetilen ayarlara tek erisim noktasi.
 *
 * Gizli degerler (API anahtarlari) is_encrypted ile isaretlenir ve
 * uygulama anahtariyla sifrelenmis olarak saklanir.
 */
class SettingsRepository
{
    private const CACHE_KEY = 'kosar.settings';

    /** @var array<string, mixed>|null */
    private ?array $cache = null;

    public function get(string $group, string $key, mixed $default = null): mixed
    {
        return $this->all()["{$group}.{$key}"] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function group(string $group): array
    {
        $values = [];
        $prefix = $group.'.';

        foreach ($this->all() as $compound => $value) {
            if (str_starts_with($compound, $prefix)) {
                $values[substr($compound, strlen($prefix))] = $value;
            }
        }

        return $values;
    }

    public function set(string $group, string $key, mixed $value, string $cast = 'string', bool $encrypted = false): void
    {
        $setting = Setting::query()->firstOrNew(['group' => $group, 'key' => $key]);

        $setting->cast = $cast;
        $setting->is_encrypted = $encrypted;
        $setting->setTypedValue($value);
        $setting->save();

        $this->flush();
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, array{cast?: string, encrypted?: bool}>  $schema
     */
    public function setMany(string $group, array $values, array $schema = []): void
    {
        foreach ($values as $key => $value) {
            $this->set(
                $group,
                $key,
                $value,
                $schema[$key]['cast'] ?? 'string',
                $schema[$key]['encrypted'] ?? false,
            );
        }
    }

    public function forget(string $group, string $key): void
    {
        Setting::query()->where('group', $group)->where('key', $key)->delete();

        $this->flush();
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->cache ??= Cache::rememberForever(self::CACHE_KEY, function (): array {
            $values = [];

            foreach (Setting::query()->get() as $setting) {
                $values["{$setting->group}.{$setting->key}"] = $setting->typedValue();
            }

            return $values;
        });
    }

    public function flush(): void
    {
        $this->cache = null;
        Cache::forget(self::CACHE_KEY);
    }
}
