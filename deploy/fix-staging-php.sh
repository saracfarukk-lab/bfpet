#!/bin/bash
set -euo pipefail

echo "=== PHP mapping ==="
# CustomBuild php versions
grep -E 'php[0-9]|php1_select|php2_select' /usr/local/directadmin/custombuild/options.conf 2>/dev/null | head -30
ls -la /usr/local/php*/bin/php 2>/dev/null
# What does select 1/2 mean for admin
cat /usr/local/directadmin/data/admin/php_versions.json 2>/dev/null || cat /usr/local/directadmin/data/admin/php_versions 2>/dev/null || true
# Inspect laravel vhost php handler
grep -A40 'virtualHost laravel.kosargrup.com-443' /usr/local/directadmin/data/users/admin/openlitespeed.conf | head -50
echo "=== kosargrup.com php ==="
grep -A40 'virtualHost kosargrup.com-443' /usr/local/directadmin/data/users/admin/openlitespeed.conf | head -50
