#!/bin/bash
set -euo pipefail
LARAVEL=/home/admin/repos/kosargrup-laravel
cd /home/admin/domains/kosargrup.com/public_html

wp option get woocommerce_paynkolay_settings --format=json --allow-root > /tmp/nkolay_wp.json
chmod 600 /tmp/nkolay_wp.json

php <<'PY'
<?php
$j = json_decode(file_get_contents('/tmp/nkolay_wp.json'), true);
if (!is_array($j)) { fwrite(STDERR, "bad json\n"); exit(1); }
$sx = (string)($j['token'] ?? '');
$secret = (string)($j['merchant_secret_key'] ?? '');
echo 'keys='.implode(',', array_keys($j))."\n";
echo 'token_len='.strlen($sx)." secret_len=".strlen($secret)." testmode=".($j['testmode'] ?? '')." enabled=".($j['enabled'] ?? '')."\n";

$envPath = '/home/admin/repos/kosargrup-laravel/.env';
$text = file_get_contents($envPath);
function setk(string $text, string $k, string $v): string {
    // quote values with special chars
    $needs = preg_match('/[\s#"\\\\\']/', $v) || $v === '';
    $vv = $needs ? '"'.str_replace(['\\','"'], ['\\\\','\\"'], $v).'"' : $v;
    if (preg_match('/^'.preg_quote($k,'/').'=.*/m', $text)) {
        return preg_replace('/^'.preg_quote($k,'/').'=.*/m', $k.'='.$vv, $text);
    }
    return $text."\n{$k}={$vv}\n";
}
// Staging: enable Nkolay in TEST mode (VPOS test URL). Keep payment live OFF for dry-run first.
$text = setk($text, 'NKOLAY_ENABLED', 'true');
$text = setk($text, 'NKOLAY_TEST_MODE', 'true');
$text = setk($text, 'NKOLAY_SX', $sx);
$text = setk($text, 'NKOLAY_SECRET', $secret);
// client fields unused by VPOS form but keep placeholders
$text = setk($text, 'NKOLAY_CLIENT_CODE', '');
$text = setk($text, 'NKOLAY_CLIENT_USERNAME', '');
$text = setk($text, 'NKOLAY_CLIENT_PASSWORD', '');
$text = setk($text, 'KOSAR_ALLOW_PAYMENT_LIVE', 'false');
file_put_contents($envPath, $text);
echo "ENV_NKOLAY_WIRED\n";
PY

chown admin:admin "$LARAVEL/.env"
su -s /bin/bash admin -c "cd $LARAVEL && php artisan config:clear"
su -s /bin/bash admin -c "cd $LARAVEL && php artisan tinker --execute=\"
echo 'enabled='.(config('kosar.payments.methods.nkolay.enabled')?'1':'0');
echo ' test='.(config('kosar.payments.nkolay.test_mode')?'1':'0');
echo ' sx_len='.strlen((string)config('kosar.payments.nkolay.sx'));
echo ' secret_len='.strlen((string)config('kosar.payments.nkolay.secret'));
\""
rm -f /tmp/nkolay_wp.json
echo DONE
