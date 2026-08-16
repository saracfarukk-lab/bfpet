#!/bin/bash
set -euo pipefail

FQDN=laravel.kosargrup.com
LIVE=kosargrup.com

echo "=== DNS ==="
dig +short "$FQDN" A || getent hosts "$FQDN" || true
echo "=== HTTPS staging ==="
curl -sS -o /tmp/stg_body.html -w "HTTP:%{http_code} SSL:%{ssl_verify_result} TIME:%{time_total}\n" --connect-timeout 15 "https://${FQDN}/" || echo "CURL_FAIL"
head -c 400 /tmp/stg_body.html; echo
echo "=== title/h1 sniff ==="
grep -oiE '<title>[^<]+</title>|<h1[^>]*>[^<]+' /tmp/stg_body.html | head -5 || true
echo "=== admin login ==="
curl -sS -o /tmp/stg_admin.html -w "HTTP:%{http_code}\n" --connect-timeout 15 "https://${FQDN}/admin/login" || true
grep -oiE '<title>[^<]+</title>|password|Giriş|login' /tmp/stg_admin.html | head -10 || true
echo "=== live WP still ==="
curl -sS -o /tmp/live_body.html -w "HTTP:%{http_code}\n" --connect-timeout 15 "https://${LIVE}/" || true
grep -oiE 'WordPress|wp-content|Koşar|kosar' /tmp/live_body.html | head -8 || true
# ensure live is NOT Laravel
if grep -qi 'laravel' /tmp/live_body.html && ! grep -qi 'wp-content\|wp-includes\|WordPress' /tmp/live_body.html; then
  echo "WARN_LIVE_MIGHT_BE_LARAVEL"
else
  echo "LIVE_LOOKS_WP_OR_OK"
fi
echo "=== /laravel path on live (should 403/404) ==="
curl -sS -o /dev/null -w "HTTP:%{http_code}\n" "https://${LIVE}/laravel/" || true
echo "=== laravel log tail ==="
tail -n 30 /home/admin/repos/kosargrup-laravel/storage/logs/laravel.log 2>/dev/null || echo "NO_LOG"
