#!/bin/bash
set -euo pipefail
echo "=== SAFE SETUP: no public_html changes ==="

# 1) Composer
if ! command -v composer >/dev/null 2>&1; then
  cd /tmp
  php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
  php composer-setup.php --install-dir=/usr/local/bin --filename=composer
  rm -f composer-setup.php
fi
composer --version

# 2) Laravel deploy key (unique per repo)
if [ ! -f /root/.ssh/kosargrup_laravel_github ]; then
  ssh-keygen -t ed25519 -C "kosargrup-laravel-deploy" -f /root/.ssh/kosargrup_laravel_github -N ""
fi
echo "DEPLOY_PUB_KEY_BEGIN"
cat /root/.ssh/kosargrup_laravel_github.pub
echo "DEPLOY_PUB_KEY_END"

# Confirm WP still in place
if [ -f /home/admin/domains/kosargrup.com/public_html/index.php ]; then
  echo "WP_INDEX_STILL_PRESENT"
fi
