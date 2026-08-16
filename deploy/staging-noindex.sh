#!/bin/bash
set -euo pipefail

# Subdomain-only custom OLS/Apache tokens — noindex staging
CUST=/usr/local/directadmin/data/users/admin/domains/kosargrup.com.cust_httpd.laravel
# For OpenLiteSpeed DirectAdmin uses |CUSTOM| tokens in templates
# Prefer extraHeaders in a CUSTOM1 if available; fallback: php auto_prepend is heavy.
# DirectAdmin OLS custom: file *.cust_httpd.SUBDOMAIN with:
cat > "$CUST" <<'EOF'
|?DOCROOT=`HOME`/repos/kosargrup-laravel/public|
|*CUSTOM1|
extraHeaders               <<<END_extraHeaders
X-Robots-Tag: noindex, nofollow
END_extraHeaders
|*ENDCUSTOM1|
EOF

echo "action=rewrite&value=httpd" >> /usr/local/directadmin/data/task.queue
/usr/local/directadmin/dataskq d
/usr/local/lsws/bin/lswsctrl restart
sleep 1

echo "=== robots header ==="
curl -sSI "https://laravel.kosargrup.com/" | tr -d '\r' | grep -iE 'HTTP/|x-robots|server:' | head -10
curl -sSI "https://kosargrup.com/" | tr -d '\r' | grep -iE 'HTTP/|x-robots' | head -5
echo "DONE"
