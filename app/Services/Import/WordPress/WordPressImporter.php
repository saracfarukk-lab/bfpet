<?php

declare(strict_types=1);

namespace App\Services\Import\WordPress;

use Illuminate\Support\Facades\DB;

class WordPressImporter
{
    public function __construct(
        private readonly DatabaseWordPressLoader $loader,
        private readonly CatalogImporter $catalog,
        private readonly ContentImporter $content,
        private readonly CommerceImporter $commerce,
    ) {}

    /**
     * @param  list<string>  $only
     */
    public function import(?WordPressDump $dump = null, bool $dryRun = false, array $only = [], ?string $connection = null): ImportReport
    {
        $report = new ImportReport;
        $report->dryRun = $dryRun;
        $dump ??= $this->loader->load($connection ?: (string) config('kosar.import.connection'));

        $run = function () use ($dump, $report, $only): void {
            $sections = $only === [] ? ['catalog', 'content', 'commerce'] : $only;

            if (in_array('catalog', $sections, true)) {
                $this->catalog->import($dump, $report);
            }

            if (in_array('content', $sections, true)) {
                $this->content->import($dump, $report, $this->catalog->mediaMap());
            }

            if (in_array('commerce', $sections, true)) {
                $this->commerce->import($dump, $report);
            }
        };

        if ($dryRun) {
            DB::beginTransaction();

            try {
                $run();
            } finally {
                DB::rollBack();
            }

            return $report;
        }

        $run();

        return $report;
    }
}
