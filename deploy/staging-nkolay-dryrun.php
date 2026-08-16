#!/usr/bin/env php
<?php
/**
 * Staging Nkolay dry-run: cart → checkout order with nkolay → pay → simulate success.
 */
$base = 'https://laravel.kosargrup.com';
$cookie = '/tmp/stg_nkolay_cookies.txt';
@unlink($cookie);

function req(string $method, string $url, ?string $body, string $cookie, array $headers = [], bool $follow = false): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => $follow,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HEADER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 45,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    $parts = explode("\r\n\r\n", (string) $raw, 2);
    // handle multiple header blocks when follow
    $bodyOut = $parts[1] ?? '';
    if (count($parts) > 2) {
        $bodyOut = $parts[count($parts) - 1];
    }
    return ['code' => $code, 'headers' => $parts[0] ?? '', 'body' => $bodyOut, 'err' => $err, 'raw' => (string) $raw];
}

function csrf(string $html): string {
    if (preg_match('/csrf-token"\s+content="([^"]+)"/', $html, $m)) return $m[1];
    if (preg_match('/name="_token"\s+value="([^"]+)"/', $html, $m)) return $m[1];
    return '';
}

function xsrf(string $cookieFile): string {
    foreach (@file($cookieFile) ?: [] as $line) {
        if (str_contains($line, "XSRF-TOKEN\t")) {
            $p = explode("\t", trim($line));
            return urldecode($p[6] ?? '');
        }
    }
    return '';
}

$prod = req('GET', $base.'/urun/kosar-ksv-600-sanayi-tipi-vantilator-24-ayakli/', null, $cookie);
$token = csrf($prod['body']);
preg_match('/name="product_id"\s+value="(\d+)"/', $prod['body'], $m);
$pid = $m[1] ?? '';
echo "PROD:{$prod['code']} pid={$pid}\n";

$headers = ['Content-Type: application/x-www-form-urlencoded', 'Referer: '.$base.'/urun/kosar-ksv-600-sanayi-tipi-vantilator-24-ayakli/'];
$xs = xsrf($cookie);
if ($xs !== '') $headers[] = 'X-XSRF-TOKEN: '.$xs;
$add = req('POST', $base.'/sepet/ekle', http_build_query(['_token'=>$token,'product_id'=>$pid,'quantity'=>1]), $cookie, $headers);
echo "ADD:{$add['code']}\n";

$chk = req('GET', $base.'/odeme/', null, $cookie, [], true);
echo "CHECKOUT:{$chk['code']}\n";
$token = csrf($chk['body']);
if (!str_contains($chk['body'], 'value="nkolay"')) {
    echo "NKOLAY_OPTION_MISSING\n";
    // dump payment method radios
    preg_match_all('/name="payment_method"\s+value="([^"]+)"/', $chk['body'], $mm);
    echo 'methods='.implode(',', $mm[1] ?? [])."\n";
    exit(2);
}
echo "NKOLAY_OPTION_OK\n";

// Minimal checkout fields — inspect required inputs
preg_match_all('/name="(billing_[^"]+|shipping_[^"]+|payment_method|customer_[^"]+)"/', $chk['body'], $fields);
echo 'fields_sample='.implode(',', array_slice(array_unique($fields[1] ?? []), 0, 40))."\n";

$payload = [
    '_token' => $token,
    'payment_method' => 'nkolay',
    'accept_terms' => '1',
    'billing' => [
        'first_name' => 'Test',
        'last_name' => 'Nkolay',
        'email' => 'nkolay-test@kosargrup.com',
        'phone' => '05343451073',
        'city' => 'İstanbul',
        'district' => 'Bağcılar',
        'address_line_1' => 'Test Mah. Staging Cad. No:1',
        'country' => 'TR',
    ],
];
$headers = ['Content-Type: application/x-www-form-urlencoded', 'Referer: '.$base.'/odeme/'];
$xs = xsrf($cookie);
if ($xs !== '') $headers[] = 'X-XSRF-TOKEN: '.$xs;
$post = req('POST', $base.'/odeme/', http_build_query($payload), $cookie, $headers, false);
echo "ORDER_POST:{$post['code']}\n";
if (preg_match('/^Location:\s*(.+)$/mi', $post['headers'], $m)) {
    echo 'LOC:'.trim($m[1])."\n";
    $loc = trim($m[1]);
} else {
    echo "NO_REDIRECT\n";
    if (preg_match('/<title>([^<]+)</', $post['body'], $m)) echo "TITLE:{$m[1]}\n";
    // show validation errors
    if (preg_match_all('/text-red[^>]*>([^<]+)/', $post['body'], $errs)) {
        echo 'ERRS:'.implode(' | ', array_slice($errs[1], 0, 10))."\n";
    }
    exit(3);
}

$pay = req('GET', $loc, null, $cookie, [], true);
echo "PAY:{$pay['code']}\n";
if (preg_match('/<title>([^<]+)</', $pay['body'], $m)) echo "PAY_TITLE:{$m[1]}\n";
$dry = str_contains($pay['body'], 'dry-run') || str_contains($pay['body'], 'Canlı ödeme kapalı');
$sim = str_contains($pay['body'], 'simüle') || str_contains($pay['body'], 'simulate') || str_contains($pay['body'], 'Ödemeyi başarılı');
$form = str_contains($pay['body'], 'nkolay-payment-form') || str_contains($pay['body'], 'paynkolay');
echo 'DRY='.($dry?'1':'0').' SIM='.($sim?'1':'0').' FORM='.($form?'1':'0')."\n";

if ($sim && preg_match('/action="([^"]*simule[^"]*)"/', $pay['body'], $m)) {
    $simUrl = html_entity_decode($m[1]);
    $token = csrf($pay['body']);
    $headers = ['Content-Type: application/x-www-form-urlencoded', 'Referer: '.$loc];
    $xs = xsrf($cookie);
    if ($xs !== '') $headers[] = 'X-XSRF-TOKEN: '.$xs;
    $simRes = req('POST', $simUrl, http_build_query(['_token'=>$token,'result'=>'success']), $cookie, $headers, false);
    echo "SIM:{$simRes['code']}\n";
    if (preg_match('/^Location:\s*(.+)$/mi', $simRes['headers'], $mm)) {
        echo 'SIM_LOC:'.trim($mm[1])."\n";
        $thanks = req('GET', trim($mm[1]), null, $cookie, [], true);
        echo "THANKS:{$thanks['code']}\n";
        if (preg_match('/<title>([^<]+)</', $thanks['body'], $t)) echo "THANKS_TITLE:{$t[1]}\n";
    }
}

echo "DONE\n";
