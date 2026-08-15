<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Seo\SeoSnapshotCapturer;
use Illuminate\Console\Command;
use Throwable;

class SeoSnapshotCommand extends Command
{
    protected $signature = 'kosar:seo-snapshot
        {snapshot : live or laravel}
        {--base= : Explicit HTTP(S) base URL}
        {--paths= : Optional newline-delimited path file}';

    protected $description = 'Store a read-only SEO snapshot for the release comparison';

    public function handle(SeoSnapshotCapturer $capturer): int
    {
        $base = trim((string) $this->option('base'));

        if ($base === '') {
            $this->error('--base is required; no implicit live host is used.');

            return self::INVALID;
        }

        try {
            $result = $capturer->capture(
                (string) $this->argument('snapshot'),
                $base,
                $this->option('paths') === null ? null : (string) $this->option('paths'),
            );
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::INVALID;
        }

        $this->info("{$result['captured']} paths captured; {$result['errors']} redirect/request errors.");

        return $result['errors'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
