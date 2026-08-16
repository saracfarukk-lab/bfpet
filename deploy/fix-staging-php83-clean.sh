#!/bin/bash
set -euo pipefail

DOMAIN=kosargrup.com
SUB=laravel
OVERRIDE_FILE=/usr/local/directadmin/data/users/admin/domains/${DOMAIN}.subdomains.docroot.override

python3 - <<'PY'
from pathlib import Path
import urllib.parse
path = Path("/usr/local/directadmin/data/users/admin/domains/kosargrup.com.subdomains.docroot.override")
enc = urllib.parse.quote("/repos/kosargrup-laravel/public", safe="")
# php1_select=1 → PHP 8.3 (php1_release)
line = f"laravel=php1_select=1&private_html={enc}&public_html={enc}"
# keep other subs if any
existing = []
if path.exists():
    for raw in path.read_text().splitlines():
        if not raw.strip():
            continue
        if raw.startswith("laravel="):
            continue
        existing.append(raw)
existing.append(line)
path.write_text("\n".join(existing) + "\n")
print(path.read_text())
PY

# Ensure public path exists
test -f /home/admin/repos/kosargrup-laravel/public/index.php && echo PUBLIC_OK

echo "action=rewrite&value=httpd" >> /usr/local/directadmin/data/task.queue
/usr/local/directadmin/dataskq d
sleep 2
/usr/local/lsws/bin/lswsctrl restart
sleep 1

echo "=== scripthandler ==="
awk '/virtualHost laravel.kosargrup.com-443/,/^virtualHost /' /usr/local/directadmin/data/users/admin/openlitespeed.conf | head -60 | grep -E 'lsphp|docRoot|php1' || \
  grep -A60 'virtualHost laravel.kosargrup.com-443 {' /usr/local/directadmin/data/users/admin/openlitespeed.conf | head -55

echo "=== smoke ==="
curl -sS -o /tmp/stg_body.html -w "HTTP:%{http_code}\n" "https://laravel.kosargrup.com/"
# Show PHP version via a tiny probe if still 500
head -c 600 /tmp/stg_body.html; echo
# If still 500, check if cust_httpd needed
if grep -q '8.2.33' /tmp/stg_body.html; then
  echo "STILL_82 — trying domain.php select via DA subdomain conf"
fi
