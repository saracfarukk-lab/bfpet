<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Site yedegi: MySQL dump + storage/app/public (+ opsiyonel media).
 * Marka/metin: Koşar Grup — ticaret isimleri yok.
 */
final class SiteBackupManager
{
    public const MANIFEST = 'manifest.json';

    public const DATABASE_ENTRY = 'database/database.sql';

    public const STORAGE_PREFIX = 'storage/public/';

    public const MEDIA_PREFIX = 'media/uploads/';

    public const TYPE = 'kosargrup_site_backup';

    public function backupDirectory(): string
    {
        return storage_path('app/private/site-backups');
    }

    /**
     * @return list<array{name: string, path: string, size: int, created_at: string, manifest: array<string, mixed>|null}>
     */
    public function backups(): array
    {
        $this->ensureBackupDirectory();

        return collect(File::files($this->backupDirectory()))
            ->filter(fn ($file) => strtolower($file->getExtension()) === 'zip')
            ->map(fn ($file): array => [
                'name' => $file->getFilename(),
                'path' => $file->getPathname(),
                'size' => $file->getSize(),
                'created_at' => date('Y-m-d H:i:s', $file->getMTime()),
                'manifest' => $this->readManifest($file->getPathname()),
            ])
            ->sortByDesc('created_at')
            ->values()
            ->all();
    }

    public function create(?string $name = null, string $reason = 'manual', bool $includeMedia = false): string
    {
        $this->ensureBackupDirectory();

        $baseName = $this->backupFileName($name, $reason);
        $zipPath = $this->backupDirectory().DIRECTORY_SEPARATOR.$baseName;
        $tmpSql = storage_path('app/private/site-backup-dump-'.uniqid('', true).'.sql');

        try {
            $this->dumpDatabase($tmpSql);

            $zip = new ZipArchive;
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Yedek arşivi oluşturulamadı.');
            }

            $storageFiles = $this->listFilesUnder(storage_path('app/public'));
            $mediaFiles = $includeMedia ? $this->listFilesUnder(public_path('wp-content/uploads'), 5000) : [];

            $manifest = [
                'type' => self::TYPE,
                'version' => 1,
                'created_at' => now()->toDateTimeString(),
                'app_name' => config('app.name'),
                'app_url' => (string) config('app.url'),
                'reason' => $reason,
                'database' => [
                    'connection' => (string) config('database.default'),
                    'driver' => (string) config('database.connections.'.config('database.default').'.driver'),
                    'entry' => self::DATABASE_ENTRY,
                ],
                'storage' => [
                    'prefix' => self::STORAGE_PREFIX,
                    'file_count' => count($storageFiles),
                ],
                'media' => [
                    'included' => $includeMedia,
                    'prefix' => self::MEDIA_PREFIX,
                    'file_count' => count($mediaFiles),
                ],
            ];

            $zip->addFromString(
                self::MANIFEST,
                (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            );
            $zip->addFile($tmpSql, self::DATABASE_ENTRY);

            foreach ($storageFiles as $file) {
                $zip->addFile($file['path'], self::STORAGE_PREFIX.$file['relative']);
            }

            foreach ($mediaFiles as $file) {
                $zip->addFile($file['path'], self::MEDIA_PREFIX.$file['relative']);
            }

            $zip->close();
        } finally {
            if (is_file($tmpSql)) {
                @unlink($tmpSql);
            }
        }

        if (! is_file($zipPath)) {
            throw new RuntimeException('Yedek dosyası yazılamadı.');
        }

        return $zipPath;
    }

    public function import(UploadedFile $file): string
    {
        $this->ensureBackupDirectory();
        $real = $file->getRealPath();
        if ($real === false) {
            throw new RuntimeException('Yüklenen dosya okunamadı.');
        }

        $this->assertValidBackup($real);

        $name = 'imported-'.now()->format('Ymd-His').'-'.$this->safeName(
            pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)
        ).'.zip';
        $target = $this->backupDirectory().DIRECTORY_SEPARATOR.$name;
        File::copy($real, $target);

        return $target;
    }

    public function restore(string $fileName): void
    {
        $zipPath = $this->pathFor($fileName);
        $this->assertValidBackup($zipPath);

        $this->create('Geri yukleme oncesi otomatik yedek', 'pre-restore', false);

        $tmp = storage_path('app/private/site-backup-restore-'.uniqid('', true));
        File::ensureDirectoryExists($tmp);

        try {
            $zip = new ZipArchive;
            if ($zip->open($zipPath) !== true) {
                throw new RuntimeException('Yedek zip açılamadı.');
            }
            $zip->extractTo($tmp);
            $zip->close();

            $sql = $tmp.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'database.sql';
            if (! is_file($sql)) {
                throw new RuntimeException('Yedek içinde veritabanı dump bulunamadı.');
            }

            $this->importDatabase($sql);

            $storageSrc = $tmp.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'public';
            if (is_dir($storageSrc)) {
                $this->replaceDirectoryContents(storage_path('app/public'), $storageSrc);
            }

            $mediaSrc = $tmp.DIRECTORY_SEPARATOR.'media'.DIRECTORY_SEPARATOR.'uploads';
            if (is_dir($mediaSrc)) {
                $this->replaceDirectoryContents(public_path('wp-content/uploads'), $mediaSrc);
            }

            Cache::flush();
        } finally {
            File::deleteDirectory($tmp);
        }
    }

    public function delete(string $fileName): bool
    {
        $path = $this->pathFor($fileName);

        return File::exists($path) && File::delete($path);
    }

    public function pathFor(string $fileName): string
    {
        $base = basename($fileName);
        if ($base !== $fileName || ! str_ends_with(strtolower($base), '.zip')) {
            throw new RuntimeException('Geçersiz yedek dosyası.');
        }

        $path = $this->backupDirectory().DIRECTORY_SEPARATOR.$base;
        if (! is_file($path)) {
            throw new RuntimeException('Yedek dosyası bulunamadı.');
        }

        return $path;
    }

    private function dumpDatabase(string $targetSql): void
    {
        $connection = (string) config('database.default');
        $config = config("database.connections.{$connection}");

        if (($config['driver'] ?? '') !== 'mysql') {
            throw new RuntimeException('Site yedeği şu an yalnızca MySQL bağlantısı ile çalışır.');
        }

        $mysqldump = $this->mysqldumpBinary();
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (string) ($config['port'] ?? '3306');
        $database = (string) ($config['database'] ?? '');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');

        if ($database === '') {
            throw new RuntimeException('Veritabanı adı boş.');
        }

        $args = [
            $mysqldump,
            '--host='.$host,
            '--port='.$port,
            '--user='.$username,
            '--single-transaction',
            '--routines',
            '--triggers',
            '--default-character-set=utf8mb4',
            '--result-file='.$targetSql,
            $database,
        ];

        $result = Process::env([
            'MYSQL_PWD' => $password,
        ])->timeout(300)->run($args);

        if (! $result->successful() || ! is_file($targetSql) || filesize($targetSql) === 0) {
            throw new RuntimeException('mysqldump başarısız: '.trim($result->errorOutput() ?: $result->output() ?: 'bilinmeyen hata'));
        }
    }

    private function importDatabase(string $sqlPath): void
    {
        $connection = (string) config('database.default');
        $config = config("database.connections.{$connection}");

        if (($config['driver'] ?? '') !== 'mysql') {
            throw new RuntimeException('Geri yükleme yalnızca MySQL ile desteklenir.');
        }

        $mysql = $this->mysqlBinary();
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (string) ($config['port'] ?? '3306');
        $database = (string) ($config['database'] ?? '');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');

        DB::disconnect($connection);

        $result = Process::env([
            'MYSQL_PWD' => $password,
        ])->timeout(600)->input(File::get($sqlPath))->run([
            $mysql,
            '--host='.$host,
            '--port='.$port,
            '--user='.$username,
            '--default-character-set=utf8mb4',
            $database,
        ]);

        if (! $result->successful()) {
            throw new RuntimeException('MySQL geri yükleme başarısız: '.trim($result->errorOutput() ?: $result->output() ?: 'bilinmeyen hata'));
        }
    }

    private function mysqldumpBinary(): string
    {
        $configured = (string) env('MYSQLDUMP_PATH', '');
        $candidates = array_filter([
            $configured,
            'C:\\xampp\\mysql\\bin\\mysqldump.exe',
            'mysqldump',
        ]);

        foreach ($candidates as $bin) {
            if ($bin === 'mysqldump' || is_file($bin)) {
                return $bin;
            }
        }

        throw new RuntimeException('mysqldump bulunamadı. MYSQLDUMP_PATH ile yolu tanımlayın.');
    }

    private function mysqlBinary(): string
    {
        $configured = (string) env('MYSQL_CLIENT_PATH', '');
        $candidates = array_filter([
            $configured,
            'C:\\xampp\\mysql\\bin\\mysql.exe',
            'mysql',
        ]);

        foreach ($candidates as $bin) {
            if ($bin === 'mysql' || is_file($bin)) {
                return $bin;
            }
        }

        throw new RuntimeException('mysql istemcisi bulunamadı. MYSQL_CLIENT_PATH ile yolu tanımlayın.');
    }

    /**
     * @return list<array{path: string, relative: string}>
     */
    private function listFilesUnder(string $root, ?int $limit = null): array
    {
        $root = rtrim(str_replace('\\', '/', $root), '/');
        if (! is_dir($root)) {
            return [];
        }

        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $path = str_replace('\\', '/', $file->getPathname());
            $relative = ltrim(Str::after($path, $root), '/');
            if ($relative === '' || str_contains($relative, '..')) {
                continue;
            }

            $files[] = ['path' => $file->getPathname(), 'relative' => $relative];

            if ($limit !== null && count($files) >= $limit) {
                break;
            }
        }

        return $files;
    }

    private function replaceDirectoryContents(string $destination, string $source): void
    {
        File::ensureDirectoryExists($destination);

        foreach (File::allFiles($source) as $file) {
            $relative = ltrim(str_replace('\\', '/', Str::after($file->getPathname(), $source)), '/');
            if ($relative === '' || str_contains($relative, '..')) {
                continue;
            }

            $target = $destination.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
            File::ensureDirectoryExists(dirname($target));
            File::copy($file->getPathname(), $target);
        }
    }

    private function assertValidBackup(string $zipPath): void
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Yedek zip dosyası açılamadı.');
        }

        $hasManifest = false;
        $hasDatabase = false;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = (string) $zip->getNameIndex($i);
            $this->assertSafeEntry($entry);
            $hasManifest = $hasManifest || $entry === self::MANIFEST;
            $hasDatabase = $hasDatabase || $entry === self::DATABASE_ENTRY;
        }

        $manifestRaw = $zip->getFromName(self::MANIFEST);
        $zip->close();

        $decoded = is_string($manifestRaw) ? json_decode($manifestRaw, true) : null;
        if (! $hasManifest || ! $hasDatabase || ! is_array($decoded) || ($decoded['type'] ?? null) !== self::TYPE) {
            throw new RuntimeException('Bu dosya geçerli bir Koşar Grup site yedeği değil.');
        }
    }

    private function assertSafeEntry(string $entry): void
    {
        if ($entry === '' || str_starts_with($entry, '/') || str_contains($entry, '\\') || str_contains($entry, '..')) {
            throw new RuntimeException('Yedek içinde güvenli olmayan dosya yolu var.');
        }
    }

    /** @return array<string, mixed>|null */
    private function readManifest(string $zipPath): ?array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            return null;
        }

        $raw = $zip->getFromName(self::MANIFEST);
        $zip->close();
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        return is_array($decoded) ? $decoded : null;
    }

    private function backupFileName(?string $name, string $reason): string
    {
        $stamp = now()->format('Ymd-His');
        $safe = $this->safeName($name ?: $reason);

        return 'site-backup-'.$stamp.($safe !== '' ? '-'.$safe : '').'.zip';
    }

    private function safeName(?string $name): string
    {
        $name = Str::slug((string) $name, '-');

        return mb_substr($name, 0, 60);
    }

    private function ensureBackupDirectory(): void
    {
        File::ensureDirectoryExists($this->backupDirectory());
    }
}
