<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\SeoBaseline;
use App\Services\Seo\SeoReleaseGate;
use Illuminate\Console\Command;

class SeoCompareCommand extends Command
{
    protected $signature = 'kosar:seo-compare
        {--allow-new=* : Intentionally new paths}
        {--allow-removed=* : Intentionally removed paths}
        {--allow-redirected=* : Live 200 paths intentionally redirected by Laravel}';

    protected $description = 'Compare live/Laravel SEO snapshots and run read-only release audits';

    public function handle(SeoReleaseGate $gate): int
    {
        if (! SeoBaseline::query()->where('snapshot', SeoBaseline::SNAPSHOT_LIVE)->exists()
            || ! SeoBaseline::query()->where('snapshot', SeoBaseline::SNAPSHOT_LARAVEL)->exists()) {
            $this->error('Both live and laravel snapshots are required.');

            return self::FAILURE;
        }

        $result = $gate->compare(
            array_values((array) $this->option('allow-new')),
            array_values((array) $this->option('allow-removed')),
            array_values((array) $this->option('allow-redirected')),
        );

        if ($result['differences'] !== []) {
            $this->table(
                ['Level', 'Path', 'Difference'],
                array_map(fn (array $row): array => [$row['severity'], $row['path'], $row['issue']], $result['differences']),
            );
        }

        if ($result['redirect_issues'] !== []) {
            $this->table(
                ['Redirect issue', 'Source', 'Detail'],
                array_map(fn (array $row): array => [$row['type'], $row['source'], $row['detail']], $result['redirect_issues']),
            );
        }

        foreach ($result['media']['missing'] as $missing) {
            $this->error("Missing media #{$missing['id']}: {$missing['legacy_path']}");
        }

        $this->line("Media checked: {$result['media']['checked']}; missing: ".count($result['media']['missing']));

        if ($result['critical'] > 0) {
            $this->error("Release blocked by {$result['critical']} critical issue(s).");

            return self::FAILURE;
        }

        $this->info('SEO release gate passed.');

        return self::SUCCESS;
    }
}
