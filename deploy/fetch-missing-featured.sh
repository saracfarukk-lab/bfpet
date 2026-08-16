#!/bin/bash
set -euo pipefail
LARAVEL=/home/admin/repos/kosargrup-laravel
DEST="${LARAVEL}/public/wp-content/uploads"
LIVE=https://kosargrup.com

files=(
  "blog-featured/2026/05/vantilator-nedir-cesitleri-secim-rehberi-featured-kosar.jpg"
  "blog-featured/2026/05/sanayi-tipi-vantilator-kac-watt-olmali-featured-kosar.jpg"
  "blog-featured/2026/05/en-iyi-sanayi-tipi-vantilator-featured-kosar.jpg"
  "blog-featured/2026/05/ayakli-mi-duvar-tipi-mi-sanayi-vantilator-featured-kosar.jpg"
)

for rel in "${files[@]}"; do
  out="${DEST}/${rel}"
  mkdir -p "$(dirname "$out")"
  code=$(curl -sS -o "$out" -w "%{http_code}" "${LIVE}/wp-content/uploads/${rel}" || echo FAIL)
  if [ "$code" != "200" ]; then
    rm -f "$out"
    echo "MISS $rel -> $code"
  else
    echo "OK $rel ($(wc -c < "$out") bytes)"
  fi
done
chown -R admin:admin "${LARAVEL}/public/wp-content/uploads/blog-featured" 2>/dev/null || true
echo DONE_FEATURED
