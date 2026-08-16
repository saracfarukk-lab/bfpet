<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$p = App\Models\Product::query()->where('review_count', '>', 0)->orderByDesc('review_count')->first(['slug', 'review_count', 'average_rating']);
echo $p ? "{$p->slug}|{$p->review_count}|{$p->average_rating}\n" : "NONE\n";
