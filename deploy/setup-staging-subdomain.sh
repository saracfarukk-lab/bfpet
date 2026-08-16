#!/bin/bash
set -euo pipefail

DOMAIN=kosargrup.com
SUB=laravel
FQDN="${SUB}.${DOMAIN}"
USER=admin
HOME_DIR=/home/${USER}
LARAVEL_PUBLIC=/home/admin/repos/kosargrup-laravel/public
DA_USER_DOMAINS=/usr/local/directadmin/data/users/${USER}/domains

echo "=== 1) Create subdomain if missing ==="
if grep -qx "$SUB" "${DA_USER_DOMAINS}/${DOMAIN}.subdomains" 2>/dev/null; then
  echo "SUBDOMAIN_EXISTS"
else
  # DirectAdmin task queue create
  echo "action=create&domain=${DOMAIN}&subdomain=${SUB}" >> /usr/local/directadmin/data/task.queue
  /usr/local/directadmin/dataskq d
  sleep 2
  # Fallback: ensure listed
  if ! grep -qx "$SUB" "${DA_USER_DOMAINS}/${DOMAIN}.subdomains" 2>/dev/null; then
    echo "$SUB" >> "${DA_USER_DOMAINS}/${DOMAIN}.subdomains"
    sort -u -o "${DA_USER_DOMAINS}/${DOMAIN}.subdomains" "${DA_USER_DOMAINS}/${DOMAIN}.subdomains"
  fi
fi
cat "${DA_USER_DOMAINS}/${DOMAIN}.subdomains" || true

echo "=== 2) Docroot override → Laravel public ==="
# Paths relative to user home; php1_select=1 → PHP 8.3
OVERRIDE_FILE="${DA_USER_DOMAINS}/${DOMAIN}.subdomains.docroot.override"
python3 - <<PY
from pathlib import Path
import urllib.parse
path = Path("${OVERRIDE_FILE}")
enc = urllib.parse.quote("/repos/kosargrup-laravel/public", safe="")
line = f"${SUB}=php1_select=1&private_html={enc}&public_html={enc}"
rows = []
if path.exists():
    rows = [r for r in path.read_text().splitlines() if r.strip() and not r.startswith("${SUB}=")]
rows.append(line)
path.write_text("\n".join(rows) + "\n")
print(path.read_text())
PY

echo "=== 3) Neutralize public_html/${SUB} on LIVE (no Laravel leak via /laravel/) ==="
LIVE_SUBDIR="${HOME_DIR}/domains/${DOMAIN}/public_html/${SUB}"
mkdir -p "$LIVE_SUBDIR"
# Deny web access from main domain path; subdomain uses override docroot
cat > "${LIVE_SUBDIR}/.htaccess" <<'HT'
Require all denied
HT
cat > "${LIVE_SUBDIR}/index.php" <<'PHP'
<?php
http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo "Not found";
PHP
chown -R admin:admin "$LIVE_SUBDIR"

echo "=== 4) Ensure DNS A record for ${FQDN} ==="
DB=/var/named/${DOMAIN}.db
if ! grep -qE "^${SUB}[[:space:]]" "$DB"; then
  # Insert before first blank/MX or at end of A records
  SERIAL=$(grep -E '^[0-9]{10}' "$DB" | head -1 | tr -d '[:space:]' || true)
  if [ -n "${SERIAL:-}" ]; then
    NEWSERIAL=$((SERIAL + 1))
    sed -i "s/${SERIAL}/${NEWSERIAL}/" "$DB"
  fi
  # Add A record after www line
  if grep -qE '^www[[:space:]]' "$DB"; then
    sed -i "/^www[[:space:]]/a\\${SUB}\t3600\tIN\tA\t187.124.22.157" "$DB"
  else
    echo -e "${SUB}\t3600\tIN\tA\t187.124.22.157" >> "$DB"
  fi
  echo "DNS_A_ADDED"
else
  echo "DNS_A_EXISTS"
fi
grep -E "^${SUB}[[:space:]]|^www[[:space:]]" "$DB" || true
# Reload named
if systemctl is-active named >/dev/null 2>&1; then
  systemctl reload named || rndc reload || true
elif systemctl is-active bind9 >/dev/null 2>&1; then
  systemctl reload bind9 || true
else
  rndc reload 2>/dev/null || true
fi

echo "=== 5) Rewrite web configs ==="
echo "action=rewrite&value=httpd" >> /usr/local/directadmin/data/task.queue
/usr/local/directadmin/dataskq d
sleep 2

# Verify vhost mentions Laravel path or FQDN
if grep -R "laravel.kosargrup.com\|kosargrup-laravel/public" /usr/local/directadmin/data/users/admin/ 2>/dev/null | head -5; then
  echo "VHOST_HINT_FOUND"
else
  echo "VHOST_HINT_MISSING — will inspect OLS"
fi

# Reload OpenLiteSpeed
if [ -x /usr/local/lsws/bin/lswsctrl ]; then
  /usr/local/lsws/bin/lswsctrl restart || /usr/local/lsws/bin/lswsctrl reload || true
fi

echo "=== 6) SSL (Let's Encrypt) for ${FQDN} ==="
# Request cert including subdomain; do not remove existing kosargrup.com certs carelessly
/usr/local/directadmin/scripts/letsencrypt.sh request "${FQDN}" 2>&1 | tail -40 || true
# Also try adding to parent domain SAN if dedicated fails
/usr/local/directadmin/scripts/letsencrypt.sh request "${DOMAIN}" 4096 www.${DOMAIN} ${DOMAIN} ${FQDN} 2>&1 | tail -40 || true

echo "=== 7) Staging APP_URL (live flags stay false) ==="
ENV=/home/admin/repos/kosargrup-laravel/.env
python3 - <<PY
from pathlib import Path
import re
p = Path("$ENV")
text = p.read_text()
def setk(text, k, v):
    if re.search(rf"^{k}=.*$", text, re.M):
        return re.sub(rf"^{k}=.*$", f"{k}={v}", text, flags=re.M)
    return text + f"\n{k}={v}\n"
text = setk(text, "APP_URL", "https://${FQDN}")
text = setk(text, "KOSAR_CANONICAL_HOST", "https://${FQDN}")
text = setk(text, "APP_DEBUG", "false")
for k in ["KOSAR_ALLOW_LIVE_WRITES","KOSAR_ALLOW_PAYMENT_LIVE","KOSAR_ALLOW_MARKETPLACE_LIVE","KOSAR_ALLOW_COMMON_PANEL_LIVE","KOSAR_ALLOW_NOTIFICATIONS_LIVE","KOSAR_ALLOW_SHIPPING_LIVE"]:
    text = setk(text, k, "false")
p.write_text(text)
print("ENV_STAGING_URL_SET")
PY
chown admin:admin "$ENV"
su -s /bin/bash admin -c 'cd /home/admin/repos/kosargrup-laravel && php artisan config:clear && php artisan route:clear && php artisan view:clear'

echo "=== 8) Ensure admin user for panel smoke ==="
ADMIN_COUNT=$(su -s /bin/bash admin -c 'cd /home/admin/repos/kosargrup-laravel && php artisan tinker --execute="echo \\App\\Models\\User::query()->where(\"email\",\"admin@kosargrup.com\")->count();"' 2>/dev/null | tr -d '\r' | tail -1)
if [ "${ADMIN_COUNT:-0}" = "0" ]; then
  su -s /bin/bash admin -c 'cd /home/admin/repos/kosargrup-laravel && php artisan kosar:create-admin --name="Staging Admin" --email="admin@kosargrup.com" --password="KosarStaging!2026" --role=super-admin'
else
  echo "ADMIN_EXISTS"
fi

echo "=== 9) Confirm LIVE WP untouched ==="
test -f /home/admin/domains/kosargrup.com/public_html/wp-config.php && echo WP_STILL_LIVE
head -c 60 /home/admin/domains/kosargrup.com/public_html/index.php; echo

echo "SETUP_STAGING_DONE ${FQDN}"
