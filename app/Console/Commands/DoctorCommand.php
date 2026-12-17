<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Database\ReadOnlyConnectionViolation;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class DoctorCommand extends Command
{
    protected $signature = 'kosar:doctor {--json : Sonucu JSON olarak yazdir}';

    protected $description = 'Ortam, izolasyon ve guvenlik sigortalarini dogrular';

    /** @var list<array{group: string, name: string, status: string, detail: string}> */
    private array $results = [];

    private bool $failed = false;

    public function handle(LiveWriteGuard $guard): int
    {
        $this->checkRuntime();
        $this->checkWritableRoot();
        $this->checkReadOnlySources();
        $this->checkApplicationDatabase();
        $this->checkLegacyConnections();
        $this->checkSafetyFlags($guard);

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'ok' => ! $this->failed,
                'checks' => $this->results,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return $this->failed ? self::FAILURE : self::SUCCESS;
        }

        $this->render();

        return $this->failed ? self::FAILURE : self::SUCCESS;
    }

    private function checkRuntime(): void
    {
        $this->assert(
            'Çalışma ortamı',
            'PHP >= 8.3',
            version_compare(PHP_VERSION, '8.3.0', '>='),
            PHP_VERSION,
        );

        foreach (['pdo_mysql', 'mbstring', 'intl', 'gd', 'zip', 'curl', 'openssl'] as $extension) {
            $this->assert(
                'Çalışma ortamı',
                "PHP eklentisi: {$extension}",
                extension_loaded($extension),
                extension_loaded($extension) ? 'yüklü' : 'EKSİK',
            );
        }

        $this->assert(
            'Çalışma ortamı',
            'APP_KEY tanımlı',
            (string) config('app.key') !== '',
            (string) config('app.key') !== '' ? 'tanımlı' : 'boş',
        );

        foreach (['framework', 'logs', 'app'] as $dir) {
            $path = storage_path($dir);
            $this->assert(
                'Çalışma ortamı',
                "storage/{$dir} yazılabilir",
                is_writable($path),
                $path,
            );
        }
    }

    private function checkWritableRoot(): void
    {
        // Uygulama kökü, salt-okunur kaynak projelerden birinin içinde olmamalı.
        /** @var list<string> $sources */
        $sources = array_values(array_filter((array) config('kosar.isolation.read_only_paths', [])));
        $base = $this->normalize(base_path());
        $inside = array_filter(
            $sources,
            fn (string $path): bool => str_starts_with($base, $this->normalize($path)),
        );

        $this->assert(
            'İzolasyon',
            'Yazılabilir kök kaynak klasörlerin dışında',
            $inside === [],
            base_path(),
        );
    }

    private function checkReadOnlySources(): void
    {
        /** @var list<string> $paths */
        $paths = config('kosar.isolation.read_only_paths', []);

        if ($paths === []) {
            $this->assert('İzolasyon', 'Kaynak proje yolları tanımlı', false, 'KOSAR_SOURCE_* değişkenleri boş');

            return;
        }

        $base = $this->normalize(base_path());

        foreach ($paths as $path) {
            $label = basename(rtrim($path, '\\/'));
            $normalized = $this->normalize($path);

            // Kaynak klasör bu makinede yoksa (ör. CI veya başka geliştirici) yalnızca uyar.
            if (is_dir($path)) {
                $this->assert('İzolasyon', "Kaynak mevcut: {$label}", true, $path);
            } else {
                $this->warn2('İzolasyon', "Kaynak mevcut: {$label}", 'bulunamadı — '.$path);
            }

            $this->assert(
                'İzolasyon',
                "Kaynak yazılabilir kökün dışında: {$label}",
                ! str_starts_with($normalized, $base),
                $normalized,
            );
        }
    }

    private function checkApplicationDatabase(): void
    {
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        try {
            DB::connection($connection)->select('select 1');
            $this->assert('Veritabanı', "Bağlantı: {$connection}", true, $database);
        } catch (Throwable $e) {
            $this->assert('Veritabanı', "Bağlantı: {$connection}", false, $e->getMessage());

            return;
        }

        /** @var list<string> $legacyConnections */
        $legacyConnections = config('kosar.isolation.read_only_connections', []);

        $legacyDatabases = array_map(
            static fn (string $name): string => (string) config("database.connections.{$name}.database"),
            $legacyConnections,
        );

        $this->assert(
            'Veritabanı',
            'Uygulama veritabanı kaynak veritabanlarından ayrı',
            ! in_array($database, $legacyDatabases, true),
            $database.' ↮ '.implode(', ', $legacyDatabases),
        );
    }

    private function checkLegacyConnections(): void
    {
        /** @var list<string> $connections */
        $connections = config('kosar.isolation.read_only_connections', []);

        foreach ($connections as $name) {
            $this->assert(
                'İzolasyon',
                "read_only bayrağı: {$name}",
                config("database.connections.{$name}.read_only") === true,
                (string) config("database.connections.{$name}.database"),
            );

            try {
                DB::connection($name)->select('select 1');
                $reachable = true;
                $detail = (string) config("database.connections.{$name}.database");
            } catch (Throwable $e) {
                $reachable = false;
                $detail = $e->getMessage();
            }

            if (! $reachable) {
                $this->warn2('İzolasyon', "Bağlantı: {$name}", 'ulaşılamadı — '.$detail);

                continue;
            }

            $this->assert('İzolasyon', "Bağlantı: {$name}", true, $detail);

            // Bariyerin gercekten calistigini kanitla.
            $blocked = false;

            try {
                DB::connection($name)->statement('CREATE TABLE kosar_doctor_probe (id int)');
            } catch (ReadOnlyConnectionViolation) {
                $blocked = true;
            } catch (Throwable $e) {
                $blocked = false;
                $detail = 'Beklenmeyen hata: '.$e->getMessage();
            }

            $this->assert(
                'İzolasyon',
                "Yazma bariyeri etkin: {$name}",
                $blocked,
                $blocked ? 'yazma denemesi engellendi' : $detail,
            );
        }
    }

    private function checkSafetyFlags(LiveWriteGuard $guard): void
    {
        foreach ($guard->status() as $flag => $enabled) {
            $this->results[] = [
                'group' => 'Güvenlik sigortaları',
                'name' => $flag,
                'status' => $enabled ? 'live' : 'ok',
                'detail' => $enabled ? 'AÇIK — gerçek istek gönderilir' : 'kapalı (dry run)',
            ];
        }
    }

    private function assert(string $group, string $name, bool $passed, string $detail = ''): void
    {
        $this->results[] = [
            'group' => $group,
            'name' => $name,
            'status' => $passed ? 'ok' : 'fail',
            'detail' => $detail,
        ];

        if (! $passed) {
            $this->failed = true;
        }
    }

    private function warn2(string $group, string $name, string $detail): void
    {
        $this->results[] = [
            'group' => $group,
            'name' => $name,
            'status' => 'warn',
            'detail' => $detail,
        ];
    }

    private function render(): void
    {
        $current = null;

        foreach ($this->results as $result) {
            if ($result['group'] !== $current) {
                $current = $result['group'];
                $this->newLine();
                $this->line("<options=bold>{$current}</>");
            }

            $icon = match ($result['status']) {
                'ok' => '<fg=green>  ✓</>',
                'warn' => '<fg=yellow>  !</>',
                'live' => '<fg=yellow>  ⚑</>',
                default => '<fg=red>  ✗</>',
            };

            $this->line(sprintf('%s %s <fg=gray>%s</>', $icon, str_pad($result['name'], 44), $result['detail']));
        }

        $this->newLine();

        if ($this->failed) {
            $this->error('Doğrulama başarısız. Yukarıdaki ✗ maddelerini düzeltin.');

            return;
        }

        $this->info('Ortam ve izolasyon doğrulaması geçti.');
    }

    private function normalize(string $path): string
    {
        return rtrim(str_replace('\\', '/', $path), '/');
    }
}
