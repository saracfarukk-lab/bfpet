#!/bin/bash
set -euo pipefail
LARAVEL=/home/admin/repos/kosargrup-laravel

echo "=== fetch remaining media from live host (temp canonical) ==="
# Temporarily point host to live WP for HTTP GET of missing files only
su -s /bin/bash admin -c "cd ${LARAVEL} && php -r '
\$env=file_get_contents(\".env\");
file_put_contents(\"/tmp/kosar_env_bak_canonical\", \$env);
\$env=preg_replace(\"/^KOSAR_CANONICAL_HOST=.*/m\", \"KOSAR_CANONICAL_HOST=https://kosargrup.com\", \$env);
file_put_contents(\".env\", \$env);
'"
su -s /bin/bash admin -c "cd ${LARAVEL} && php artisan config:clear && php artisan kosar:sync-legacy-media --from-live"
# Restore staging canonical
su -s /bin/bash admin -c "cd ${LARAVEL} && cp /tmp/kosar_env_bak_canonical .env && php artisan config:clear"
rm -f /tmp/kosar_env_bak_canonical

echo "=== smoke URLs ==="
# Pick a product slug if any
SLUG=$(su -s /bin/bash admin -c "cd ${LARAVEL} && php artisan tinker --execute=\"echo optional(\\App\\Models\\Product::query()->whereNotNull('slug')->first())->slug;\"")
PAGE=$(su -s /bin/bash admin -c "cd ${LARAVEL} && php artisan tinker --execute=\"echo optional(\\App\\Models\\Page::query()->where('slug','!=','')->first())->slug;\"")
POST=$(su -s /bin/bash admin -c "cd ${LARAVEL} && php artisan tinker --execute=\"echo optional(\\App\\Models\\Post::query()->whereNotNull('slug')->first())->slug;\"")
echo "SAMPLE product=$SLUG page=$PAGE post=$POST"

curl -sS -o /tmp/h.html -w "HOME:%{http_code}\n" "https://laravel.kosargrup.com/"
grep -oE '<title>[^<]+</title>' /tmp/h.html

# Try common storefront paths from config
for path in "/" "/urunler" "/blog" "/sepet" "/iletisim" "/yonetim/giris"; do
  code=$(curl -sS -o /tmp/p.html -w "%{http_code}" "https://laravel.kosargrup.com${path}")
  title=$(grep -oE '<title>[^<]+</title>' /tmp/p.html | head -1)
  echo "PATH ${path} -> ${code} ${title}"
done

if [ -n "${SLUG}" ] && [ "${SLUG}" != "" ]; then
  code=$(curl -sS -o /tmp/pr.html -w "%{http_code}" "https://laravel.kosargrup.com/urun/${SLUG}")
  echo "PRODUCT /urun/${SLUG} -> ${code}"
  grep -oE '<title>[^<]+</title>' /tmp/pr.html | head -1
  # check an image 200
  img=$(grep -oE '/wp-content/uploads/[^\"[:space:]]+\.(jpg|jpeg|png|webp)' /tmp/pr.html | head -1)
  if [ -n "${img}" ]; then
    curl -sS -o /dev/null -w "IMG ${img} -> %{http_code}\n" "https://laravel.kosargrup.com${img}"
  fi
fi

echo "=== live still WP ==="
curl -sS -o /dev/null -w "LIVE:%{http_code}\n" "https://kosargrup.com/"
grep -c wp-content <(curl -sS "https://kosargrup.com/") || true
test -f /home/admin/domains/kosargrup.com/public_html/wp-config.php && echo WP_STILL_LIVE

echo "=== counts ==="
su -s /bin/bash admin -c "cd ${LARAVEL} && php artisan tinker --execute=\"
echo 'products='.\\App\\Models\\Product::count()
  .' pages='.\\App\\Models\\Page::count()
  .' posts='.\\App\\Models\\Post::count()
  .' redirects='.\\App\\Models\\Redirect::count()
  .' media='.\\App\\Models\\Media::count()
  .' orders='.\\App\\Models\\Order::count();
\""

echo "SMOKE_CONTENT_DONE"
