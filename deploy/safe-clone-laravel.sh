#!/bin/bash
set -euo pipefail
export COMPOSER_ALLOW_SUPERUSER=1

echo "=== Clone Laravel (parallel to WP; public_html untouched) ==="
mkdir -p /home/admin/repos
if [ -d /home/admin/repos/kosargrup-laravel/.git ]; then
  echo "REPO_ALREADY_EXISTS — pulling"
  cd /home/admin/repos/kosargrup-laravel
  GIT_SSH_COMMAND='ssh -i /root/.ssh/kosargrup_laravel_github -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new' \
    git pull --ff-only origin main
else
  GIT_SSH_COMMAND='ssh -i /root/.ssh/kosargrup_laravel_github -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new' \
    git clone git@github.com:kosarteknikservis-pixel/kosargrup-laravel.git /home/admin/repos/kosargrup-laravel
fi

cd /home/admin/repos/kosargrup-laravel
echo "HEAD=$(git rev-parse --short HEAD)"

# Ownership: keep readable by admin user later
chown -R admin:admin /home/admin/repos/kosargrup-laravel || true

echo "=== composer install --no-dev ==="
# Run as admin if possible to avoid root-owned vendor
if id admin >/dev/null 2>&1; then
  su -s /bin/bash admin -c 'cd /home/admin/repos/kosargrup-laravel && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction'
else
  composer install --no-dev --optimize-autoloader --no-interaction
fi

echo "=== .env bootstrap (no live flip) ==="
if [ ! -f .env ]; then
  if [ -f .env.production.example ]; then
    cp .env.production.example .env
  else
    cp .env.example .env
  fi
  # Force safe flags — never enable live cutover accidentally
  php -r '
    $env = file_get_contents(".env");
    $replacements = [
      "/^APP_ENV=.*/m" => "APP_ENV=production",
      "/^APP_DEBUG=.*/m" => "APP_DEBUG=false",
      "/^APP_URL=.*/m" => "APP_URL=https://kosargrup.com",
    ];
    foreach ($replacements as $pat => $rep) {
      if (preg_match($pat, $env)) $env = preg_replace($pat, $rep, $env);
      else $env .= "\n".$rep."\n";
    }
    // Keep cutover gates off if present
    foreach (["KOSAR_ALLOW_LIVE","KOSAR_ALLOW_CUTOVER","KOSAR_ALLOW_PUBLIC"] as $k) {
      if (preg_match("/^".$k."=.*/m", $env)) $env = preg_replace("/^".$k."=.*/m", $k."=false", $env);
    }
    file_put_contents(".env", $env);
  '
  php artisan key:generate --force --no-interaction
  echo "ENV_CREATED"
else
  echo "ENV_ALREADY_EXISTS"
fi

# storage perms
chmod -R ug+rwx storage bootstrap/cache 2>/dev/null || true
chown -R admin:admin storage bootstrap/cache .env 2>/dev/null || true

echo "=== Verify WP document root untouched ==="
head -c 80 /home/admin/domains/kosargrup.com/public_html/index.php | tr '\n' ' '
echo
ls -la /home/admin/domains/kosargrup.com/public_html/wp-config.php >/dev/null && echo "WP_CONFIG_STILL_PRESENT"
echo "DONE_SAFE_CLONE"
