#!/bin/bash
set -euo pipefail
cd /home/admin/repos/kosargrup-laravel
php artisan config:clear
php artisan route:clear
php artisan view:clear
php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
echo "force_noindex=";
var_export(config("kosar.seo.force_noindex"));
echo "\n";
$c = $app->make(App\Http\Controllers\Storefront\RobotsController::class);
$r = $c();
echo substr($r->getContent(), 0, 200);
echo "\n";
'
curl -sS "https://laravel.kosargrup.com/robots.txt" | head -10
echo "---"
curl -sS -H "Cache-Control: no-cache" "https://laravel.kosargrup.com/robots.txt?nocache=$(date +%s)" | head -10
