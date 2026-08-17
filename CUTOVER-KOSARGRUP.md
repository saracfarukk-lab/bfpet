# Koşar Grup — WordPress → Laravel canlı geçiş checklist

**Hedef:** [https://kosargrup.com/](https://kosargrup.com/) üzerindeki WordPress’i kapatıp Laravel vitrin + paneli (`kosargruppanelli`) yayınlamak.

**Kural:** Geçiş tamamlanana kadar canlı WP’ye Laravel kodu yazılmaz; import yalnızca **okur**. DNS / document root değişimi **son adım**dır.

---

## 0) Şu anki durum (2026-08-17)

| Kalem | Durum |
|--------|--------|
| GitHub `main` | `44b0b4e` — vitrin paritesi + skip-page 301 |
| Staging deploy | Kod + `public/build` yüklendi (git fetch sunucuda kırık → SCP) |
| Staging smoke | `laravel.kosargrup.com` 200; Blog, WhatsApp, çerez, 301 OK |
| Yerel `kosar:doctor` | Geçti |
| Yerel `kosar:cutover-check` + SEO gate | Geçti (medya eksik 0) |
| WP tam yedek (sunucu) | `/home/admin/backups/wp-20260817-*` |
| Laravel DB yedek (yerel) | `storage/app/backups/laravel-20260817-*` |
| Canlı site | Hâlâ WordPress (`public_html/wp-config.php`) |
| Document root flip | **Yapılmadı** |
| Production `.env` (`kosargrup.com`) | **Yok / hazırlanmadı** |
| Laravel cron + queue (kosargrup) | **Kurulmadı** |
| PayTR canlı anahtarlar prod `.env` | Staging test; prod bekliyor |
| GSC sitemap swap | Manuel — cutover sonrası |

**Karar:** Vitrin + SEO + veri hazır; cutover = prod `.env` + cron + son delta + DNS/docroot + smoke + bayrak açma.

**Sunucu notu:** `/home/admin/repos/kosargrup-laravel` içinde `git fetch` deploy key hatası veriyor. Cutover öncesi GitHub deploy key’i düzeltin veya deploy’u GitHub Actions ile otomatikleştirin.

---

## 1) Geçiş öncesi (yerel / staging) — zorunlu

- [x] WordPress **tam yedek** (DB + `public_html`) — `deploy/backup-live-wp.sh` → `/home/admin/backups/wp-20260817-*`
- [x] Laravel DB yedek: `php artisan kosar:backup-database`
- [x] Son delta import: `php artisan kosar:import-wordpress --only=content` (staging 2026-08-17)
- [x] Medya: staging’de ~7416 dosya (`public/wp-content/uploads`)
- [x] 301 kuralları: import + skip-page (`/anasayfa/`, `/magaza/`, …) — 16 adet
- [x] Denetim: `kosar:cutover-check` yeşil (yerel + staging)
- [x] Asset: `npm run build` + staging `public/build` sync
- [x] Staging smoke: anasayfa, blog, kategori, 301, WhatsApp, çerez
- [ ] Staging’de **gerçek PayTR/N Kolay** test siparişi (anahtarlar dolu mu doğrula)
- [ ] Sunucu **git deploy key** düzelt (fetch/push)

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
- [ ] Cron: `* * * * * cd /home/admin/repos/kosargrup-laravel && php artisan schedule:run`
- [ ] Queue worker: `php artisan queue:work --sleep=1 --tries=3` (supervisor / hosting “daemon”)

> **2026-08-17:** Sunucuda yalnızca `kosarservis.com` cron’u var; **kosargrup-laravel için cron/queue yok** — cutover öncesi zorunlu.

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

## 10) Kalan vitrin farkları (cutover’ı bloklamaz)

| Kalem | Durum | Not |
|--------|--------|-----|
| Header Blog + 3 seviye menü | Tamam (staging) | Import menü + fallback |
| Footer 4 kolon + kurumsal | Tamam | `footer_legal` import |
| WhatsApp Joinchat + ürün CTA | Tamam | `905343451073` |
| Çerez bandı + footer ayarları | Tamam | Gtag consent ile bağlı |
| Mobil alt bar (Mağaza/Ara/Hesap/Kategoriler) | Tamam | |
| Favicon | Tamam | logo SVG |
| Hero overlay görünür metin | Açık | Canlıda görsel üstü yazı; Laravel `sr-only` — isteğe bağlı |
| Gtag + Ads (GT-NMDN6V9S / AW-18107511707) | Kısmen | Kod var; çerez kabul sonrası yüklenir |
| `KOSAR_SAME_AS` (sosyal profiller) | Boş | Panelden gerçek URL girilmeli |
| Ürün “N kişi sepete ekledi” | Yok | Canlı sosyal kanıt widget’ı — opsiyonel |
| PayTR POS taksit tablosu birebir | Bilinçli fark | Eşit taksit kuralı |

---

## 11) Cutover günü — onay sonrası uygulama sırası

**Önkoşul:** Siz “DNS/docroot flip onaylı” demeden 12–14 adımı uygulamayın.

1. Bakım modu (kısa) — WP veya hosting
2. Son delta: `php artisan kosar:import-wordpress` (sunucuda, WP read-only)
3. `public_html` → `public_html_wp_backup_YYYYMMDD` (WP silinmez)
4. Document root → `/home/admin/repos/kosargrup-laravel/public` (DirectAdmin)
5. Production `.env` (aşağı) — **staging `.env` kopyalamayın**
6. `php artisan migrate --force && php artisan kosar:sync-permissions`
7. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
8. Cron + queue worker aç (§2)
9. Smoke (§6) — `KOSAR_FORCE_NOINDEX=false` + `KOSAR_CANONICAL_HOST=https://kosargrup.com`
10. Bayrakları sırayla: notifications → payment (test sipariş) → common_panel
11. GSC: WP sitemap kaldır → `https://kosargrup.com/sitemap_index.xml`
12. WP GitHub deploy workflow’unu durdur (eski siteyi ezmesin)

**Production `.env` kritik satırlar** (`.env.production.example`):

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://kosargrup.com
KOSAR_CANONICAL_HOST=https://kosargrup.com
KOSAR_FORCE_NOINDEX=false
KOSAR_WHATSAPP_NUMBER=905343451073
KOSAR_ANALYTICS_ENABLED=true
KOSAR_GTAG_ID=GT-NMDN6V9S
KOSAR_ADS_ID=AW-18107511707
# Başta kapalı; smoke sonrası tek tek
KOSAR_ALLOW_LIVE_WRITES=false
KOSAR_ALLOW_PAYMENT_LIVE=false
PAYTR_TEST_MODE=true
```

---

## 12) Yerelde periyodik kontrol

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
