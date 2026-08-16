#!/usr/bin/env php
<?php
// Staging cart smoke with proper Laravel CSRF cookie handling
$base = 'https://laravel.kosargrup.com';
$cookieFile = '/tmp/stg_cart_php.txt';
@unlink($cookieFile);

function req(string $method, string $url, ?string $body, string $cookieFile, array $headers = []): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HEADER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    $parts = explode("\r\n\r\n", (string) $raw, 2);
    return ['code' => $code, 'headers' => $parts[0] ?? '', 'body' => $parts[1] ?? '', 'err' => $err];
}

$prod = req('GET', $base.'/urun/kosar-ksv-600-sanayi-tipi-vantilator-24-ayakli/', null, $cookieFile);
echo "PROD:{$prod['code']}\n";
if (!preg_match('/csrf-token"\s+content="([^"]+)"/', $prod['body'], $m)) {
    fwrite(STDERR, "No CSRF\n");
    exit(1);
}
$token = $m[1];
if (!preg_match('/name="product_id"\s+value="(\d+)"/', $prod['body'], $m)) {
    fwrite(STDERR, "No product_id\n");
    exit(1);
}
$pid = $m[1];

// Read XSRF-TOKEN cookie if present
$xsrf = '';
foreach (file($cookieFile) as $line) {
    if (str_contains($line, "XSRF-TOKEN\t")) {
        $parts = explode("\t", trim($line));
        $xsrf = urldecode($parts[6] ?? '');
    }
}

$post = http_build_query([
    '_token' => $token,
    'product_id' => $pid,
    'quantity' => 1,
]);
$headers = [
    'Content-Type: application/x-www-form-urlencoded',
    'Referer: '.$base.'/urun/kosar-ksv-600-sanayi-tipi-vantilator-24-ayakli/',
];
if ($xsrf !== '') {
    $headers[] = 'X-XSRF-TOKEN: '.$xsrf;
}

$add = req('POST', $base.'/sepet/ekle', $post, $cookieFile, $headers);
echo "ADD:{$add['code']}\n";
if (preg_match('/^Location:\s*(.+)$/mi', $add['headers'], $m)) {
    echo "LOC:".trim($m[1])."\n";
}
if ($add['code'] === 405) {
    $add = req('POST', $base.'/sepet/ekle/', $post, $cookieFile, $headers);
    echo "ADD_SLASH:{$add['code']}\n";
    if (preg_match('/^Location:\s*(.+)$/mi', $add['headers'], $m)) {
        echo "LOC:".trim($m[1])."\n";
    }
}

$cart = req('GET', $base.'/sepet/', null, $cookieFile);
echo "CART:{$cart['code']}\n";
if (preg_match('/<title>([^<]+)</', $cart['body'], $m)) {
    echo "TITLE:{$m[1]}\n";
}
$hasItem = stripos($cart['body'], 'KSV-600') !== false && (stripos($cart['body'], 'Ara toplam') !== false || stripos($cart['body'], 'qty') !== false || stripos($cart['body'], 'adet') !== false || stripos($cart['body'], 'quantity') !== false || preg_match('/name="quantity"/', $cart['body']));
echo $hasItem ? "CART_HAS_ITEM=1\n" : "CART_HAS_ITEM=0\n";
// Dump a clue
foreach (['Sepet boş', 'sepetiniz boş', 'Ara toplam', 'Ödemeye geç', 'quantity', 'KSV-600'] as $needle) {
    if (stripos($cart['body'], $needle) !== false) {
        echo "FOUND:$needle\n";
    }
}

$pay = req('GET', $base.'/odeme/', null, $cookieFile);
echo "ODEME:{$pay['code']}\n";
if (preg_match('/<title>([^<]+)</', $pay['body'], $m)) {
    echo "ODEME_TITLE:{$m[1]}\n";
}
foreach (['PayTR', 'Kredi', 'Havale', 'Ödeme yöntemi', 'merchant'] as $needle) {
    if (stripos($pay['body'], $needle) !== false) {
        echo "PAY_FOUND:$needle\n";
    }
}
