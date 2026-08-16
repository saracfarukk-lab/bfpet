#!/bin/bash
set -euo pipefail

echo "=== staging home ==="
curl -sS -o /tmp/stg.html -w "HOME:%{http_code}\n" "https://laravel.kosargrup.com/"
grep -oE '<title>[^<]+</title>' /tmp/stg.html
echo "=== admin login ==="
curl -sS -o /tmp/adm.html -w "ADMIN:%{http_code}\n" "https://laravel.kosargrup.com/admin/login"
grep -oE '<title>[^<]+</title>' /tmp/adm.html || head -c 300 /tmp/adm.html
echo "=== phpinfo sniff via artisan ==="
su -s /bin/bash admin -c 'cd /home/admin/repos/kosargrup-laravel && php -r "echo PHP_VERSION;"'
# Web PHP version via temporary file
cat > /home/admin/repos/kosargrup-laravel/public/__phpv.php <<'PHP'
<?php header('Content-Type: text/plain'); echo PHP_VERSION;
PHP
curl -sS "https://laravel.kosargrup.com/__phpv.php"
echo
rm -f /home/admin/repos/kosargrup-laravel/public/__phpv.php
echo "=== live WP ==="
curl -sS -o /tmp/live.html -w "LIVE:%{http_code}\n" "https://kosargrup.com/"
grep -oE '<title>[^<]+</title>' /tmp/live.html | head -1
# Ensure live still has wp-content assets reference
grep -c 'wp-content' /tmp/live.html || true
# Ensure staging is Laravel (csrf-token meta typical)
grep -c 'csrf-token' /tmp/stg.html || true
echo "=== products count staging DB ==="
su -s /bin/bash admin -c 'cd /home/admin/repos/kosargrup-laravel && php artisan tinker --execute="echo \"products=\".\\App\\Models\\Product::query()->count().\" pages=\".\\App\\Models\\Page::query()->count().\" users=\".\\App\\Models\\User::query()->count();"'
echo "SMOKE_DONE"
