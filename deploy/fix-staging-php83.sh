#!/bin/bash
set -euo pipefail

DOMAIN=kosargrup.com
SUB=laravel
OVERRIDE_FILE=/usr/local/directadmin/data/users/admin/domains/${DOMAIN}.subdomains.docroot.override

# php1_select=1 → php1_release=8.3
ENC_PUBLIC=$(python3 - <<'PY'
import urllib.parse
print(urllib.parse.quote("/repos/kosargrup-laravel/public", safe=""))
PY
)
OVERRIDE_LINE="${SUB}=php1_select=1&private_html=${ENC_PUBLIC}&public_html=${ENC_PUBLIC}"

if grep -q "^${SUB}=" "$OVERRIDE_FILE"; then
  sed -i "s|^${SUB}=.*|${OVERRIDE_LINE}|" "$OVERRIDE_FILE"
else
  echo "$OVERRIDE_LINE" >> "$OVERRIDE_FILE"
fi
echo "OVERRIDE_NOW:"
cat "$OVERRIDE_FILE"

echo "action=rewrite&value=httpd" >> /usr/local/directadmin/data/task.queue
/usr/local/directadmin/dataskq d
sleep 2
/usr/local/lsws/bin/lswsctrl restart

echo "=== verify scripthandler ==="
grep -A55 'virtualHost laravel.kosargrup.com-443' /usr/local/directadmin/data/users/admin/openlitespeed.conf | grep -E 'lsphp|scripthandler|docRoot' | head -15

echo "=== smoke ==="
curl -sS -o /tmp/stg_body.html -w "HTTP:%{http_code}\n" --connect-timeout 15 "https://laravel.kosargrup.com/"
head -c 500 /tmp/stg_body.html; echo
grep -oiE '<title>[^<]+</title>' /tmp/stg_body.html | head -3 || true
curl -sS -o /tmp/stg_admin.html -w "ADMIN:%{http_code}\n" "https://laravel.kosargrup.com/admin/login"
grep -oiE '<title>[^<]+</title>' /tmp/stg_admin.html | head -3 || true
# live still WP
curl -sS -o /dev/null -w "LIVE:%{http_code}\n" "https://kosargrup.com/"
