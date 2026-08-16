# Koşar Grup — WordPress → Laravel canlı geçiş checklist

**Hedef:** [https://kosargrup.com/](https://kosargrup.com/) üzerindeki WordPress’i kapatıp Laravel vitrin + paneli (`kosargruppanelli`) yayınlamak.

**Kural:** Geçiş tamamlanana kadar canlı WP’ye Laravel kodu yazılmaz; import yalnızca **okur**. DNS / document root değişimi **son adım**dır.

---

## 0) Şu anki durum (2026-08-15)

| Kalem | Durum |
|--------|--------|
| Panel paritesi P0–P3 | Tamam |
| Yerel `kosar:doctor` | Geçti |
| Yerel `kosar:cutover-check` + SEO gate | Geçti |
| Medya disk eksik | 0 |
| Canlı site | Hâlâ WordPress |
| Production deploy | Yapılmadı |
| PayTR canlı anahtar (yerel) | Boş / test |

**Karar:** Kod hazır; cutover = sunucu + `.env` + son import + DNS.

---

## 1) Geçiş öncesi (yerel / staging) — zorunlu

- [ ] WordPress **tam yedek** (DB + `wp-content`) — hosting paneli / cPanel
- [ ] Laravel DB yedek: `php artisan kosar:backup-database`
- [ ] Son delta import: `php artisan kosar:import-wordpress`
- [ ] Medya: `php artisan kosar:sync-legacy-media` (gerekirse `--from-live`)
- [ ] 301 kuralları: `php artisan kosar:sync-seo-rules`
- [ ] Denetim: `php artisan kosar:cutover-check` (yeşil)
- [ ] Asset: `npm ci && npm run build`
- [ ] `php artisan test` yeşil (veya en azından kritik suite)
- [ ] Staging’de görsel smoke: anasayfa, kategori, ürün, sepet, blog, iletişim
- [ ] Staging’de ödeme **test modu** (PayTR test)

---

## 2) Sunucu gereksinimleri

- [ ] PHP **≥ 8.3** + eklentiler: `pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`, `curl`, `openssl`
- [ ] MySQL 8 (Laravel DB ayrı; WP DB’ye yazma yok)
- [ ] Composer 2
- [ ] Node 20+ (build CI’da veya deploy öncesi lokal `public/build` yüklenir)
- [ ] Document root → Laravel `public/`
- [ ] `storage/` ve `bootstrap/cache/` yazılabilir
- [ ] `php artisan storage:link`
- [ ] HTTPS (Let’s Encrypt / hosting SSL)
- [ ] Cron: `* * * * * php /path/to/artisan schedule:run`
- [ ] Queue worker: `php artisan queue:work --sleep=1 --tries=3` (supervisor / hosting “daemon”)

Zamanlanmış işler (`routes/console.php`):

- `kosar:release-expired-reservations` — 5 dk
- `kosar:dispatch-common-panel` — 1 dk
- `kosar:resolve-marketplace-jobs` — 1 dk
- `kosar:fetch-marketplace-orders` — 5 dk
- `kosar:sync-marketplace-price-stock` — 15 dk

---

## 3) Production `.env` (özet)

Şablon: `.env.production.example`

Kritik değerler:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://kosargrup.com
KOSAR_CANONICAL_HOST=https://kosargrup.com
# Cutover smoke sonrası false; staging’de her zaman true
KOSAR_FORCE_NOINDEX=false
# İsteğe bağlı GSC HTML meta (DNS doğrulama kullanıyorsanız boş)
GOOGLE_SITE_VERIFICATION=

# Başta KAPALI tut; smoke sonrası tek tek aç
KOSAR_ALLOW_LIVE_WRITES=false
KOSAR_ALLOW_PAYMENT_LIVE=false
KOSAR_ALLOW_NOTIFICATIONS_LIVE=false
KOSAR_ALLOW_COMMON_PANEL_LIVE=false
KOSAR_ALLOW_MARKETPLACE_LIVE=false
```

Ödeme (PayTR) anahtarlarını production’a **elle** koy; `PAYTR_TEST_MODE=true` ile ilk siparişleri doğrula, sonra `false`.

---

## 4) Deploy sırası (önerilen)

1. Sunucuda kodu yükle (git pull / rsync); `public/build` dahil
2. `composer install --no-dev --optimize-autoloader`
3. `.env` production değerleriyle
4. `php artisan key:generate` (ilk kurulumda; varsa dokunma)
5. `php artisan migrate --force`
6. `php artisan kosar:sync-permissions`
7. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
8. `php artisan storage:link`
9. Cron + queue worker aç
10. **Geçici URL / hosts** ile smoke (DNS henüz WP’de kalabilir)
11. Bakım modu WP veya hosting’de kısa süre
12. Son `kosar:import-wordpress` delta
13. Document root / DNS → Laravel `public`
14. Canlı smoke (aşağıdaki liste)
15. Canlı bayrakları sırayla aç: notifications → payment → common_panel → (isteğe bağlı) marketplace

---

## 5) DNS / document root flip checklist

- [ ] WP klasörünü silme; `public_html_wp_backup` olarak taşı
- [ ] Laravel `public` içeriği veya alias document root
- [ ] Eski `/wp-admin` erişimi kapanmalı (veya 403)
- [ ] `https://kosargrup.com/` Laravel anasayfa
- [ ] `https://kosargrup.com/yonetim/giris` panel
- [ ] `https://kosargrup.com/wp-content/uploads/...` görseller 200

---

## 6) Canlı smoke (flip sonrası 30 dk)

- [ ] Anasayfa + menü + logo
- [ ] Kategori + ürün + fiyat/stok
- [ ] Sepete ekle → checkout
- [ ] PayTR test / düşük tutarlı gerçek ödeme (karar size)
- [ ] Sipariş paneli + mail / Telegram (bayrak açıksa)
- [ ] Blog yazısı + sayfa (Hakkımızda, İletişim)
- [ ] Arama
- [ ] 301 örnekleri (eski WP URL)
- [ ] `https://kosargrup.com/robots.txt` → Allow + Sitemap satırları
- [ ] `KOSAR_FORCE_NOINDEX=false` + `KOSAR_CANONICAL_HOST=https://kosargrup.com`
- [ ] GSC: eski WP sitemap kaldır → `https://kosargrup.com/sitemap_index.xml` gönder
- [ ] GSC URL Inspection: anasayfa + 1 ürün
- [ ] Rich Results: örnek ürün (Offer + AggregateRating)
- [ ] Mobil menü / sepet

---

## 7) Geri dönüş planı (rollback)

1. Document root’u WP yedeğine çevir
2. DNS TTL düşük tutulduysa hızlı yayılır
3. Laravel DB’ye dokunulmuş siparişler varsa not et; WP’ye otomatik geri yazılmaz
4. PayTR callback URL’lerini eski haline al (gerekirse)

---

## 8) Sizin sağlamanız gerekenler (benim erişimim yok)

Hosting paneline / SSH’e erişim olmadan deploy yapılamaz. Lütfen paylaşın veya siz uygulayın:

1. Hosting türü (cPanel / Plesk / VPS / Cloud)
2. SSH var mı?
3. Domain document root yolu
4. Production MySQL bilgileri (yeni DB)
5. PayTR canlı / test anahtarları hazır mı?
6. Ortak Panel `COMMON_PANEL_API_KEY` var mı?

Bu bilgiler gelince deploy komutlarını hosting tipinize göre netleştiririm.

---

## 9) Yerelde şimdi çalıştırılacaklar

```bash
php artisan kosar:backup-database
php artisan kosar:cutover-check
npm run build
```

İsteğe bağlı delta:

```bash
php artisan kosar:import-wordpress
php artisan kosar:sync-seo-rules
```
