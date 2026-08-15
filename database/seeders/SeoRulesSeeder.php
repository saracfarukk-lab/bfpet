<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\Seo\RedirectWriter;
use Illuminate\Database\Seeder;

class SeoRulesSeeder extends Seeder
{
    public function run(RedirectWriter $writer): void
    {
        $writer->syncLegacyRules();
    }
}
