#!/bin/bash
set -euo pipefail
LARAVEL=/home/admin/repos/kosargrup-laravel
BASE=https://laravel.kosargrup.com
SC=/tmp/stg_cart_cookies.txt
rm -f "$SC"

echo "=== doctor after fix ==="
su -s /bin/bash admin -c "cd $LARAVEL && php artisan kosar:doctor" || echo "DOCTOR_EXIT=$?"

echo "=== add to cart ==="
curl -sS -c "$SC" -b "$SC" -o /tmp/prod.html -w "PROD:%{http_code}\n" \
  "$BASE/urun/kosar-ksv-600-sanayi-tipi-vantilator-24-ayakli/"
TOKEN=$(php -r '
$html=file_get_contents("/tmp/prod.html");
if (preg_match("/csrf-token\"\s+content=\"([^\"]+)\"/", $html, $m)) { echo $m[1]; exit; }
if (preg_match("/name=\"_token\"\s+value=\"([^\"]+)\"/", $html, $m)) echo $m[1];
')
PID=$(php -r '
$html=file_get_contents("/tmp/prod.html");
if (preg_match("/name=\"product_id\"\s+value=\"(\d+)\"/", $html, $m)) { echo $m[1]; exit; }
if (preg_match_all("/name=\"product_id\"\s+value=\"(\d+)\"/", $html, $m)) echo $m[1][0];
')
echo "product_id=$PID token_len=${#TOKEN}"

curl -sS -c "$SC" -b "$SC" -o /tmp/cart_add.html -w "ADD:%{http_code} REDIR:%{redirect_url}\n" \
  -X POST "$BASE/sepet/ekle" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  --data-urlencode "_token=${TOKEN}" \
  --data-urlencode "product_id=${PID}" \
  --data-urlencode "quantity=1" \
  -e "$BASE/urun/kosar-ksv-600-sanayi-tipi-vantilator-24-ayakli/" \
  -L --max-redirs 5

curl -sS -c "$SC" -b "$SC" -o /tmp/cart.html -w "CART:%{http_code}\n" "$BASE/sepet/"
grep -oE '<title>[^<]+</title>' /tmp/cart.html | head -1
# Expect product name or quantity in cart
grep -oiE 'ksv-600|KSV-600|adet|Sepetiniz|boş|empty' /tmp/cart.html | head -10 || true

echo "=== checkout page ==="
for path in "/odeme" "/odeme/" "/checkout" "/siparis" "/siparis/" "/sepet/odeme" "/sepet/odeme/"; do
  code=$(curl -sS -c "$SC" -b "$SC" -o /tmp/chk.html -w "%{http_code}" -L --max-redirs 3 "$BASE$path" || echo ERR)
  title=$(grep -oE '<title>[^<]+</title>' /tmp/chk.html | head -1 || true)
  if [ "$code" != "404" ]; then
    echo "CHK $path -> $code $title"
  fi
done

echo "=== PayTR config paths ==="
su -s /bin/bash admin -c "cd $LARAVEL && php artisan tinker --execute=\"
echo 'enabled='.(config('kosar.payments.methods.paytr.enabled')?'1':'0');
echo ' test='.(config('kosar.payments.paytr.test_mode')?'1':'0');
echo ' mid='.(config('kosar.payments.paytr.merchant_id')!==''?'set':'empty');
echo ' allow_pay='.(config('kosar.live.allow_payment') ?? config('kosar.guards.payment') ?? 'n/a');
\"" 2>&1 | tail -15

echo "=== order show in panel (first) ==="
OID=$(su -s /bin/bash admin -c "cd $LARAVEL && php artisan tinker --execute=\"echo optional(\\App\\Models\\Order::query()->latest('id')->first())->id;\"")
echo "latest_order=$OID"
COOKIE=/tmp/stg_panel2.txt
rm -f "$COOKIE"
curl -sS -c "$COOKIE" -b "$COOKIE" -o /tmp/lg.html "$BASE/yonetim/giris"
TOKEN=$(php -r '$h=file_get_contents("/tmp/lg.html"); preg_match("/name=\"_token\"\s+value=\"([^\"]+)\"/",$h,$m); echo $m[1]??"";')
curl -sS -c "$COOKIE" -b "$COOKIE" -o /dev/null -X POST "$BASE/yonetim/giris" \
  --data-urlencode "_token=$TOKEN" \
  --data-urlencode "email=admin@kosargrup.com" \
  --data-urlencode "password=KosarStaging!2026" \
  -e "$BASE/yonetim/giris" -L --max-redirs 0 || true
if [ -n "$OID" ]; then
  curl -sS -c "$COOKIE" -b "$COOKIE" -o /tmp/ord.html -w "ORDER:%{http_code}\n" -L "$BASE/yonetim/siparisler/${OID}"
  grep -oE '<title>[^<]+</title>' /tmp/ord.html | head -1
fi

echo "LIVE_CHECK"
curl -sS -o /dev/null -w "LIVE:%{http_code}\n" "https://kosargrup.com/"
test -f /home/admin/domains/kosargrup.com/public_html/wp-config.php && echo WP_STILL_LIVE
echo DONE
