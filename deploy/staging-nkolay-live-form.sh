#!/bin/bash
set -euo pipefail
LARAVEL=/home/admin/repos/kosargrup-laravel

# Official PayNKolay plugin default TEST credentials (safe for staging VPOS)
# Live merchant SX stays unused while NKOLAY_TEST_MODE=true
php <<'PHP'
<?php
$envPath = '/home/admin/repos/kosargrup-laravel/.env';
$text = file_get_contents($envPath);
function setk(string $text, string $k, string $v): string {
    $needs = preg_match('/[\s#"\\\\\']/', $v) || $v === '';
    $vv = $needs ? '"'.str_replace(['\\','"'], ['\\\\','\\"'], $v).'"' : $v;
    if (preg_match('/^'.preg_quote($k,'/').'=.*/m', $text)) {
        return preg_replace('/^'.preg_quote($k,'/').'=.*/m', $k.'='.$vv, $text);
    }
    return $text."\n{$k}={$vv}\n";
}
$testSx = '118591467|bScbGDYCtPf7SS1N6PQ6/+58rFhW1WpsWINqvkJFaJlu6bMH2tgPKDQtjeA5vClpzJP24uA0vx7OX53cP3SgUspa4EvYix+1C3aXe++8glUvu9Oyyj3v300p5NP7ro/9K57Zcw==';
$testSecret = '_YckdxUbv4vrnMUZ6VQsr';
$text = setk($text, 'NKOLAY_ENABLED', 'true');
$text = setk($text, 'NKOLAY_TEST_MODE', 'true');
$text = setk($text, 'NKOLAY_SX', $testSx);
$text = setk($text, 'NKOLAY_SECRET', $testSecret);
// Staging only: allow real VPOS form POST (not kosargrup.com live)
$text = setk($text, 'KOSAR_ALLOW_PAYMENT_LIVE', 'true');
file_put_contents($envPath, $text);
echo "TEST_CREDS_AND_PAYMENT_LIVE_ON_STAGING\n";
PHP

chown admin:admin "$LARAVEL/.env"
su -s /bin/bash admin -c "cd $LARAVEL && php artisan config:clear"

# Verify start() builds form for test VPOS without placing order via HTTP browser sim
su -s /bin/bash admin -c "cd $LARAVEL && php artisan tinker --execute=\"
\\\$p = \\App\\Models\\Product::query()->where('slug','kosar-ksv-600-sanayi-tipi-vantilator-24-ayakli')->first();
\\\$o = \\App\\Models\\Order::query()->create([
  'number' => 'NKTEST'.time(),
  'status' => \\App\\Enums\\OrderStatus::Pending,
  'currency' => 'TRY',
  'subtotal' => 100,
  'discount_total' => 0,
  'shipping_total' => 0,
  'tax_total' => 0,
  'grand_total' => 100,
  'payment_method' => 'nkolay',
  'payment_method_title' => 'N Kolay',
  'billing_snapshot' => ['first_name'=>'Test','last_name'=>'Nkolay','email'=>'nkolay-test@kosargrup.com','phone'=>'05343451073','city'=>'İstanbul','address_line_1'=>'x','country'=>'TR'],
  'shipping_snapshot' => [],
]);
\\\$pay = \\\$o->payments()->create([
  'gateway' => 'nkolay',
  'status' => \\App\\Enums\\PaymentStatus::Pending,
  'amount' => 100,
  'currency' => 'TRY',
]);
\\\$session = app(\\App\\Services\\Payments\\NkolayClient::class)->start(\\\$o, \\\$pay);
echo 'dry='.(\\\$session->wasDryRun?'1':'0');
echo ' action='.(\\\$session->formAction ?? 'null');
echo ' has_hash='.(isset(\\\$session->formFields['hashData'])?'1':'0');
echo ' ref='.\\\$session->merchantOid;
\""

echo
# Confirm live kosargrup still WP and payment flag note
test -f /home/admin/domains/kosargrup.com/public_html/wp-config.php && echo WP_STILL_LIVE
grep -E '^(KOSAR_ALLOW_PAYMENT_LIVE|NKOLAY_TEST_MODE|NKOLAY_ENABLED)=' "$LARAVEL/.env"
echo DONE
