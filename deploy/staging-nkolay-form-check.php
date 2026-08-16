#!/usr/bin/env php
<?php
$base = 'https://laravel.kosargrup.com';
$cookie = '/tmp/stg_nkolay_formcheck2.txt';
@unlink($cookie);

function req(string $method, string $url, ?string $body, string $cookie, array $headers = []): array {
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HEADER => false,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 45,
    ];
    if ($body !== null) {
        $opts[CURLOPT_POSTFIELDS] = $body;
    }
    curl_setopt_array($ch, $opts);
    $bodyOut = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $final = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);
    return [$code, (string)$bodyOut, (string)$final];
}
function csrf(string $html): string {
    if (preg_match('/csrf-token"\s+content="([^"]+)"/', $html, $m)) return $m[1];
    if (preg_match('/name="_token"\s+value="([^"]+)"/', $html, $m)) return $m[1];
    return '';
}
function xsrf(string $f): string {
    foreach (@file($f) ?: [] as $line) {
        if (str_contains($line, "XSRF-TOKEN\t")) {
            $p = explode("\t", trim($line));
            return urldecode($p[6] ?? '');
        }
    }
    return '';
}

[$c, $prod] = req('GET', $base.'/urun/kosar-ksv-600-sanayi-tipi-vantilator-24-ayakli/', null, $cookie);
$token = csrf($prod);
preg_match('/name="product_id"\s+value="(\d+)"/', $prod, $m);
$pid = $m[1] ?? '';
$h = ['Content-Type: application/x-www-form-urlencoded', 'Referer: '.$base.'/urun/kosar-ksv-600-sanayi-tipi-vantilator-24-ayakli/'];
$xs = xsrf($cookie); if ($xs !== '') $h[] = 'X-XSRF-TOKEN: '.$xs;
req('POST', $base.'/sepet/ekle', http_build_query(['_token'=>$token,'product_id'=>$pid,'quantity'=>1]), $cookie, $h);

[$c, $chk] = req('GET', $base.'/odeme/', null, $cookie);
$token = csrf($chk);
$payload = http_build_query([
    '_token' => $token,
    'payment_method' => 'nkolay',
    'accept_terms' => '1',
    'billing' => [
        'first_name' => 'Test', 'last_name' => 'Nkolay', 'email' => 'nkolay-test@kosargrup.com',
        'phone' => '05343451073', 'city' => 'İstanbul', 'district' => 'Bağcılar',
        'address_line_1' => 'Test', 'country' => 'TR',
    ],
]);
$h = ['Content-Type: application/x-www-form-urlencoded', 'Referer: '.$base.'/odeme/'];
$xs = xsrf($cookie); if ($xs !== '') $h[] = 'X-XSRF-TOKEN: '.$xs;
[$c, $body, $final] = req('POST', $base.'/odeme/', $payload, $cookie, $h);
echo "AFTER_ORDER code=$c final=$final\n";

// If landed on pay page already due to follow
$pay = $body;
if (!str_contains($pay, 'nkolay-payment-form') && preg_match('#/odeme/pay/([^/\s]+)#', $final, $m)) {
    [$c, $pay, $final] = req('GET', $final, null, $cookie);
    echo "PAY_GET code=$c final=$final\n";
}

if (preg_match('/id="nkolay-payment-form"[^>]*action="([^"]+)"/', $pay, $m)
    || preg_match('/action="([^"]+)"[^>]*id="nkolay-payment-form"/', $pay, $m)) {
    echo 'ACTION='.html_entity_decode($m[1])."\n";
} else {
    echo "NO_FORM\n";
    echo 'HAS_DRY='.(str_contains($pay, 'dry-run')?'1':'0')."\n";
    echo 'SNIP='.substr(strip_tags($pay), 0, 300)."\n";
}
echo 'IS_TEST='.(str_contains($pay, 'paynkolaytest')?'1':'0')."\n";
echo 'HAS_HASH='.(str_contains($pay, 'hashData')?'1':'0')."\n";
