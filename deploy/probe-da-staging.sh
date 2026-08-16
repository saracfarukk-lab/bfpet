#!/bin/bash
set -euo pipefail

echo "=== webserver ==="
grep -E '^(port|ssl|servername|apacheconf|nginx)=|^service=' /usr/local/directadmin/conf/directadmin.conf | head -20
da build versions 2>&1 | head -30
systemctl list-units --type=service --state=running 2>/dev/null | grep -Ei 'http|nginx|litespeed|apache|httpd|ols' || true
ls /usr/local/lsws/bin/lswsctrl 2>/dev/null || true
ls /usr/sbin/nginx /usr/sbin/httpd 2>/dev/null || true

echo "=== php versions for kosargrup ==="
grep -E 'php' /usr/local/directadmin/data/users/admin/domains/kosargrup.com.conf || true
# php1_select mapping
cat /usr/local/directadmin/data/admin/php_versions 2>/dev/null || true
ls /usr/local/php*/bin/php 2>/dev/null || true

echo "=== try create subdomain via DA API (local) ==="
# DirectAdmin supports: echo "action=create&domain=...&subdomain=..." | /usr/local/directadmin/directadmin
# Newer: use dataskq
cd /usr/local/directadmin
# Show if subdomain already exists
cat data/users/admin/domains/kosargrup.com.subdomains || true
