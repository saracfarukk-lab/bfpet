<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'kosar:backup-database';

    protected $description = 'Yalnizca Laravel veritabanini storage/app/backups altina alir (WP\'ye dokunmaz)';

    public function handle(): int
    {
        $connection = (string) config('database.default');
        $driver = (string) config("database.connections.{$connection}.driver");
        $directory = storage_path('app/backups');

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $stamp = now()->format('Ymd-His');

        if ($driver === 'sqlite') {
            $path = $directory.DIRECTORY_SEPARATOR."laravel-{$stamp}.sqlite";
            $source = (string) config("database.connections.{$connection}.database");

            if ($source === ':memory:' || $source === '') {
                $this->warn('Bellek içi SQLite yedeklenmez.');

                return self::SUCCESS;
            }

            copy($source, $path);
            $this->info('Yedek: '.$path);

            return self::SUCCESS;
        }

        if ($driver !== 'mysql') {
            $this->error("Yedek bu sürücü için yok: {$driver}");

            return self::FAILURE;
        }

        $mysqldump = $this->mysqldumpPath();

        if ($mysqldump === null) {
            $this->error('mysqldump bulunamadı.');

            return self::FAILURE;
        }

        $path = $directory.DIRECTORY_SEPARATOR.'laravel-'.$stamp.'.sql';
        $process = new Process([
            $mysqldump,
            '--host='.(string) config("database.connections.{$connection}.host"),
            '--port='.(string) config("database.connections.{$connection}.port"),
            '--user='.(string) config("database.connections.{$connection}.username"),
            '--password='.(string) config("database.connections.{$connection}.password"),
            '--single-transaction',
            '--quick',
            (string) config("database.connections.{$connection}.database"),
        ]);
        $process->setTimeout(120);
        $process->run();

        if (! $process->isSuccessful()) {
            $this->error('mysqldump başarısız.');

            return self::FAILURE;
        }

        file_put_contents($path, $process->getOutput());
        $this->info('Yedek: '.$path);

        return self::SUCCESS;
    }

    private function mysqldumpPath(): ?string
    {
        $xampp = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';

        return is_file($xampp) ? $xampp : null;
    }
}
