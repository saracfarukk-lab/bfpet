#!/bin/bash
set -euo pipefail
LARAVEL=/home/admin/repos/kosargrup-laravel

echo "=== follow redirects smoke ==="
for url in \
  "https://laravel.kosargrup.com/" \
  "https://laravel.kosargrup.com/urunler/" \
  "https://laravel.kosargrup.com/blog/" \
  "https://laravel.kosargrup.com/sepet/" \
  "https://laravel.kosargrup.com/iletisim/" \
  "https://laravel.kosargrup.com/urun-kategori/vantilator/" \
  "https://laravel.kosargrup.com/urun/kosar-ksv-600-sanayi-tipi-vantilator-24-ayakli/" \
  "https://laravel.kosargrup.com/yonetim/giris"
do
  code=$(curl -sS -L -o /tmp/p.html -w "%{http_code}" --max-redirs 5 "$url")
  title=$(grep -oE '<title>[^<]+</title>' /tmp/p.html | head -1 || true)
  echo "$code $url :: $title"
done

img=$(grep -oE '/wp-content/uploads/[^\"[:space:]?]+\.(jpg|jpeg|png|webp)' /tmp/p.html | head -1 || true)
# Prefer product page images
curl -sS -L -o /tmp/pr.html "https://laravel.kosargrup.com/urun/kosar-ksv-600-sanayi-tipi-vantilator-24-ayakli/"
img=$(grep -oE '/wp-content/uploads/[^\"[:space:]?]+\.(jpg|jpeg|png|webp)' /tmp/pr.html | head -1 || true)
echo "IMG_CANDIDATE=$img"
if [ -n "${img:-}" ]; then
  curl -sS -o /dev/null -w "IMG_HTTP:%{http_code} SIZE:%{size_download}\n" "https://laravel.kosargrup.com${img}"
fi

echo "=== missing media list (sample) ==="
su -s /bin/bash admin -c "cd ${LARAVEL} && php artisan tinker --execute=\"
\\\$m = \\App\\Models\\Media::query()->orderBy('id')->get(['id','path','disk']);
\\\$miss=0; \\\$samples=[];
foreach (\\\$m as \\\$row) {
  \\\$rel = ltrim((string)(\\\$row->path ?? ''), '/');
  if (\\\$rel === '') continue;
  if (!str_starts_with(\\\$rel, 'wp-content/uploads/')) \\\$rel = 'wp-content/uploads/'.\\\$rel;
  if (!is_file(public_path(\\\$rel))) { \\\$miss++; if (count(\\\$samples)<8) \\\$samples[]=\\\$rel; }
}
echo 'media_rows='.\\\$m->count().' missing_on_disk='.\\\$miss.PHP_EOL;
echo implode(PHP_EOL, \\\$samples);
\"" 2>&1 | tail -20

echo "=== live ==="
curl -sS -o /dev/null -w "LIVE:%{http_code}\n" "https://kosargrup.com/"
test -f /home/admin/domains/kosargrup.com/public_html/wp-config.php && echo WP_STILL_LIVE

echo "=== counts ==="
su -s /bin/bash admin -c "cd ${LARAVEL} && php artisan tinker --execute=\"
echo 'products='.\\App\\Models\\Product::count()
 .' cats='.\\App\\Models\\ProductCategory::count()
 .' pages='.\\App\\Models\\Page::count()
 .' posts='.\\App\\Models\\Post::count()
 .' redirects='.\\App\\Models\\Redirect::count()
 .' orders='.\\App\\Models\\Order::count()
 .' menus='.\\App\\Models\\Menu::count();
\""

echo DONE
