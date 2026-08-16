#!/bin/bash
set -euo pipefail

# Read-only: look for Nkolay credentials in WP options (no password echo of unrelated secrets)
MYSQL_CONF=/usr/local/directadmin/conf/mysql.conf
user=$(awk -F= '/^user=/{print $2}' "$MYSQL_CONF")
pass=$(awk -F= '/^passwd=/{print $2}' "$MYSQL_CONF")

echo "=== WP options matching nkolay ==="
mysql -u"$user" -p"$pass" admin_grup -N -e "
SELECT option_name, LEFT(option_value, 80)
FROM wp_options
WHERE option_name LIKE '%nkolay%'
   OR option_name LIKE '%n_kolay%'
   OR option_value LIKE '%nkolay%'
LIMIT 30;
" 2>/dev/null || echo "WP_QUERY_FAIL"

echo "=== Woo payment gateways ==="
mysql -u"$user" -p"$pass" admin_grup -N -e "
SELECT option_name FROM wp_options
WHERE option_name LIKE 'woocommerce_%gateway%'
   OR option_name LIKE 'woocommerce_nkolay%'
   OR option_name LIKE '%paytr%'
LIMIT 40;
" 2>/dev/null || true

echo "=== staging current nkolay env ==="
grep -E '^NKOLAY_' /home/admin/repos/kosargrup-laravel/.env | sed -E 's/(PASSWORD|SECRET)=.*/\1=***/'
