# Panel Parite Planı — kosarticaret → kosargruppanelli

**Tarih:** 15 Ağustos 2026  
**Hedef:** Yönetim panelinde **eksik kalmasın**; kosarticaret paneliyle **özellik paritesi** (UX + işlev).  
**Kaynak (salt okunur):** `C:\xampp\htdocs\kosarticaretpanelli\kosar`  
**Hedef (yazılır):** `C:\xampp\htdocs\kosargruppanelli`  
**Menü referansı:** `kosarticaretpanelli/kosar/resources/views/admin/partials/sidebar-nav.blade.php`  
**Route referansı:** `kosarticaretpanelli/kosar/routes/web.php` (`yonetim` grubu)

---

## Kesin kurallar

1. Yalnızca `kosargruppanelli` yazılır; ticaret ağacına dokunulmaz.
2. Marka / metin / logo **Koşar Grup** kalır (kosarticaret ismi geçmez).
3. Vitrin (`resources/views/site`) bozulmaz; anasayfa builder/tema **mevcut Blade token’larına** bağlanır.
4. Yetki modeli **RBAC** korunur (`Permissions` + `can:`); ticaret’teki düz `is_admin` kopyalanmaz.
5. Canlı ödeme / Telegram / pazaryeri anahtarları `.env` + `LiveWriteGuard` ile kalır; panel formları değer yazar ama canlı bayrağı açmaz.
6. Grup’a özgü modüller (Ortak Panel, varyasyon, SEO 301, kurumsal fatura, toplu teklif) **silinmez**; ticaret’te olmayan ekstra olarak kalır.
7. Bu dosyadaki her `[ ]` kapanmadan parite **tamamlanmış sayılmaz**.

### Durum işaretleri

| İşaret | Anlam |
|--------|--------|
| ✅ | Grup’ta hazır / denk |
| 🟡 | Var ama ticaret’ten sığ |
| ❌ | Yok — yapılacak |
| 🔷 | Grup’a özgü (ticaret’te yok; korunur) |

---

## 0. Özet skor (kontrol anı)

| Bölüm | Skor |
|--------|------|
| Mağaza (ürün/kategori/marka/toplu) | ✅ ~95% |
| Satış (sipariş/kupon/kampanya) | 🟡 ~85% |
| Entegrasyon UI | 🟡 ~75% |
| İçerik (banner/tema/sayfa/blog/menü) | 🟡 ~80% |
| Müşteri + analytics + yorum + iletişim + bülten | ✅ ~90% |
| Sistem (ayar/yedek/performans/profil) | 🟡 ~80% |
| **Genel panel paritesi** | **🟡 P1 büyük kısmı; P2/P3 açık** |

---

## 1. Menü iskeleti (ticaret sidebar birebir)

Hedef menü grupları ticaret ile aynı hiyerarşide olacak. Grup ekstraları ayrı alt satırda tutulabilir.

### 1.1 Mağaza

| Özellik | Ticaret | Grup | İş |
|---------|---------|------|-----|
| Özet (KPI dashboard) | ✅ | ✅ | `[x]` KPI var; grafik/ziyaretçi kartı yok → P5 |
| Ürünler CRUD | ✅ | ✅ | `[x]` |
| Ürün export CSV | ✅ `products.export` | ✅ | `[x]` |
| Galeri tek görsel sil | ✅ | ✅ detach | `[x]` P1 ürün formundan galeri sil (kütüphane korunur) |
| Toplu güncelleme | ✅ + CSV | ✅ form + CSV | `[x]` |
| Kategoriler | ✅ | ✅ | `[x]` |
| Markalar | ✅ | ✅ | `[x]` |
| Ürün etiketleri | — | 🔷 | korunur |
| Özellikler / varyasyon | — | 🔷 | korunur |
| Stok ve fiyat | — | 🔷 | korunur |

### 1.2 Satış

| Özellik | Ticaret | Grup | İş |
|---------|---------|------|-----|
| Sipariş listesi + durum chip | ✅ | ✅ | `[x]` |
| Manuel sipariş oluştur | ✅ | ✅ | `[x]` |
| Sipariş düzenle (kalem/adres) | ✅ `orders.update` | ✅ | `[x]` |
| Sipariş sil / toplu sil | ✅ | ✅ | `[x]` |
| Ödeme hatırlat e-postası | ✅ | ✅ | `[x]` |
| Kargo etiketi PDF | ✅ | 🟡 yazdırılabilir etiket | `[x]` P2 derinleşebilir |
| DHL plan / gönder / sync | ✅ | ✅ dry-run | `[x]` |
| Parasut sync | ✅ | ❌ | `[ ]` P3 opsiyonel veya stub UI |
| Kuponlar | ✅ | ✅ | `[x]` |
| Kampanyalar / promotions | ✅ CRUD | ✅ ürün + otomatik | `[x]` |
| Ödemeler listesi | — | 🔷 | korunur |
| Kargo listesi | — | 🔷 | korunur |
| Kurumsal fatura | — | 🔷 | korunur |
| Toplu alım teklifleri | — | 🔷 | korunur |

### 1.3 Entegrasyonlar (ayrı ekranlar)

| Özellik | Ticaret | Grup | İş |
|---------|---------|------|-----|
| Ödeme hub (PayTR / iyzico form) | ✅ | ✅ PayTR+Nkolay form | `[x]` iyzico P3 |
| Kargo entegrasyon (DHL ayar+test) | ✅ | ✅ DHL+ücret | `[x]` |
| Bildirim Telegram ayar+test | ✅ | ✅ | `[x]` |
| Pazaryeri derin UI | ✅ çok modül | 🟡 temel | `[ ]` P2 readiness/listings/logs/barkod |
| Durum merkezi / Ortak Panel | — | 🔷 | korunur |

### 1.4 İçerik

| Özellik | Ticaret | Grup | İş |
|---------|---------|------|-----|
| Ana sayfa düzenleyici (banner builder) | ✅ | 🟡 settings builder | `[x]` vitrin bağlama P2 |
| Tema yönetimi (renk/CSS/preset/yedek) | ✅ | ✅ CSS vars + cookie preview | `[x]` |
| Sayfalar | ✅ | ✅ | `[x]` |
| Blog | ✅ | ✅ | `[x]` |
| Blog taksonomi | — | 🔷 | korunur |
| Referans projeler | ✅ | ✅ CMS | `[x]` vitrin bölümü P2 |
| Menü | ✅ | ✅ | `[x]` |
| Medya kütüphanesi | — | 🔷 | korunur |

### 1.5 Müşteri

| Özellik | Ticaret | Grup | İş |
|---------|---------|------|-----|
| Müşteri hesapları | ✅ | ✅ LTV/pazarlama | `[x]` |
| Müşteri hareketleri (analytics) | ✅ ziyaretçi+sepet | ✅ | `[x]` |
| Terk sepet sil | ✅ | ✅ | `[x]` |
| Arama analitiği | ✅ | ✅ | `[x]` |
| Yorumlar onay/sil | ✅ | ✅ | `[x]` |
| İletişim mesajları | ✅ | ✅ sil + alias | `[x]` |
| Bülten abone+kampanya | ✅ derin | ✅ test/önizle/düzenle | `[x]` |
| E-posta şablonları | ✅ create+edit | ✅ | `[x]` |

### 1.6 Sistem

| Özellik | Ticaret | Grup | İş |
|---------|---------|------|-----|
| Profil | ✅ menüde | ✅ | `[x]` |
| Site ayarları | ✅ + SMTP test | ✅ tabs + SMTP | `[x]` |
| Kargo-ödeme ayar sayfası | ✅ | ✅ entegrasyon kargo | `[x]` |
| Görsel optimizasyon | ✅ | ✅ WebP batch | `[x]` |
| Site hızı (PageSpeed) | ✅ | ✅ API + history | `[x]` |
| Site yedekleri | ✅ | ✅ MySQL+storage | `[x]` |
| Vitrin önizleme start/stop | ✅ | ❌ | `[ ]` P2 |
| AI slug/meta/generate | ✅ | ❌ | `[ ]` P3 |
| Kullanıcı / rol / log | — | 🔷 | korunur |
| SEO / yönlendirme | — | 🔷 | korunur |

---

## 2. Uygulama dalgaları (sıra zorunlu)

### P0 — Menü ve kabuk hizası (1 oturum)

Hedef: Sidebar ticaret ile aynı bölüm başlıkları + linkler (hazır olanlar bağlı, eksikler `yakında` değil **hemen yapılacak** olarak planlanır).

- `[x]` `Navigation.php` gruplarını ticaret sırasına çek: Mağaza / Satış / Entegrasyonlar / İçerik / Müşteri / Sistem
- `[x]` Profil menüde görünsün
- `[x]` “Ana sayfa düzenleyici”, “Tema”, “Müşteri hareketleri”, “Arama analitiği”, “Site yedekleri”, “Performans” menü slotları
- `[x]` İletişim ayrı üst seviye (quotes inquiries route adı `contact-messages` alias veya rename)
- `[x]` Smoke: her menü linki 200 veya bilinen WIP sayfası (2026-08-15: 47/47 GET → 200; kırık yok; WIP false-positive: sipariş durumu “Hazırlanıyor”)

**Referans:** `sidebar-nav.blade.php`  
**Dosya:** `app/Support/Admin/Navigation.php`, `resources/views/admin/layouts/app.blade.php`

---

### P1 — Operasyon paritesi (zorunlu eksikler)

#### P1.1 Sipariş derinliği

Kaynak: `Admin\OrderController`, `OrderShipmentController`, `AdminOrderEditor`

- `[x]` Sipariş güncelle (adres, kalem, not, ödeme yöntemi)
- `[x]` Sipariş sil + toplu sil (soft delete veya status cancelled + yetki)
- `[x]` Ödeme hatırlat (`payment_reminder` şablonu + `LiveWriteGuard`)
- `[x]` Kargo etiketi (basit PDF/HTML print; DHL gelene kadar yerel)

#### P1.2 Ürün export / CSV toplu

Kaynak: `Admin\ProductController@export`, `BulkProductUpdateController@applyCsv`

- `[x]` CSV/XLSX export
- `[x]` Toplu güncelleme CSV yükleme

#### P1.3 Kampanya CRUD

Kaynak: `Admin\PromotionController`

- `[x]` Kampanya create/edit/destroy ekranı (mevcut apply/end üzerine)

#### P1.4 Entegrasyon formları

Kaynak: `PaymentSettingsController`, `TelegramIntegrationController`, `ShippingSettingsController`

- `[x]` `/yonetim/entegrasyonlar/odeme` — PayTR + Nkolay form (şifreli settings)
- `[x]` `/yonetim/entegrasyonlar/bildirimler/telegram` — token/chat + test
- `[x]` Kargo ücret / ücretsiz limit ayrı “Kargo & ödeme” ekranı (veya settings sekmesi güçlendirme)
- `[x]` SMTP test butonu (`settings.smtp-test`)

#### P1.5 Analytics

Kaynak: `Admin\AnalyticsController`, `SearchAnalyticsController`

- `[x]` Migration: `page_views` / `visitors` / `search_logs` (ticaret şemasına uyarlanmış)
- `[x]` Vitrin heartbeat middleware (throttle’lı)
- `[x]` Panel: müşteri hareketleri + ziyaretçi detay
- `[x]` Terk sepet sil
- `[x]` Arama analitiği

#### P1.6 Bülten + e-posta şablon derinliği

Kaynak: `NewsletterController`, `EmailTemplateController`

- `[x]` Kampanya edit / update / preview / test
- `[x]` Şablon create / store
- `[x]` Sipariş durum güncelleme + ödeme hatırlat şablonlarını mail servisine bağla

#### P1.7 Ana sayfa builder (Fynode güvenli)

Kaynak: `HomeBannerController` + modeller `HomeBanner`, `HomeRow`

- `[x]` Migration: `home_rows`, `home_banners` (veya config JSON store)
- `[x]` Builder UI: satır/panel ekle, sırala, görsel/URL/buton
- `[x]` Vitrin `HomeController` builder verisini okusun; mevcut `kosar.storefront.home.*` fallback
- `[ ]` **Yasak:** Elementor CSS enjekte edip canlı Fynode düzenini bozmak

#### P1.8 Referans projeler

Kaynak: `ProjectReferenceController`

- `[x]` Model + migration + admin CRUD
- `[x]` Vitrin sayfası/route (slug `/referanslar/` veya ayardan)

#### P1.9 İletişim

- `[x]` Mesaj silme
- `[x]` Route alias `admin.contact-messages.*` (ticaret isimleriyle uyum)

---

### P2 — Taşıyıcı, tema, yedek, performans, pazaryeri derinliği

#### P2.1 Kargo entegrasyon

- `[x]` Carrier interface (DHL + “manuel”)
- `[x]` DHL ayar/test ekranı
- `[x]` Siparişte plan oluştur / gönder / sync / etiket (dry-run varsayılan)

#### P2.2 Tema yönetimi (güvenli)

Kaynak: `ThemeController`

- `[x]` CSS değişken seti (renk, radius, font) → `admin` + `site` token’ları
- `[x]` Preset / özel CSS / yedek / geri yükle / sıfırla
- `[x]` Önizleme cookie’si (`kg_theme_preview`)
- `[x]` **Hard rule:** mevcut Blade layout sınıf isimleri korunur; “yeni tema motoru” vitrini yeniden yazmaz

#### P2.3 Site yedekleri

Kaynak: `SiteBackupController`

- `[x]` DB + storage snapshot oluştur / indir / yükle / geri yükle / sil
- `[x]` Super-admin yetkisi + onay diyaloğu (`GERI YUKLE` phrase)

#### P2.4 Performans

- `[x]` Görsel optimizasyon kuyruğu (webp/resize) — `MediaImageOptimizer`, orijinal URL korunur
- `[x]` PageSpeed Insights ekranı (API key `.env`) — history + LCP/FCP/CLS

#### P2.5 Pazaryeri derin UI

Kaynak: `Admin\Marketplace\*` (Grup: mevcut `MarketplaceAccount` / `MarketplaceProduct` modeli)

- `[x]` Readiness — `ProductReadinessChecker` + `/yonetim/pazaryerleri/hazirlik`
- `[x]` Listings publish/retry — gönder + tekrar + toplu tekrar
- `[x]` Sync loglar — `IntegrationLog` kanal filtresi
- `[x]` Barkod/logistics import — CSV `;` ayırıcı
- `[x]` Mapping export/import — JSON yedek
- `[x]` Attribute mapping — kategori özellikleri UI
- `[x]` Channel test — hesap bağlantı testi (dry-run varsayılan)

#### P2.6 Vitrin önizleme

- `[x]` `preview.start` / `preview.stop` (draft içerik cookie + session; kaydetmeden vitrin)

---

### P3 — Opsiyonel / markaya göre

- `[x]` AI slug/meta/generate (API key; kapalı default) — `AiController` + Entegrasyonlar → AI
- `[x]` ~~Parasut OAuth + sipariş sync~~ — **iptal:** Grup’ta Parasut kullanılmıyor
- `[x]` ~~iyzico ayar ekranı~~ — **iptal:** Grup PayTR / N Kolay kullanıyor
- `[x]` ~~Pompa seçici / karşılaştırma admin’i~~ — **iptal:** Grup ürün setine uymuyor; yapılmayacak

---

## 3. Grup’ta olup ticaret’te olmayanlar (silinmez)

Bunlar parite “fazlası”dır; kaldırma yok.

- `[x]` Varyasyon yönetimi
- `[x]` Özellikler / etiketler
- `[x]` Stok hareketleri
- `[x]` SEO meta + schema özet
- `[x]` 301 yönlendirmeler + sync
- `[x]` Ortak Panel
- `[x]` Kurumsal fatura
- `[x]` Toplu alım teklifleri
- `[x]` Roller / yetkiler / işlem logları
- `[x]` Medya kütüphanesi + picker

---

## 4. Referans dosya haritası (uygularken açılacaklar)

| Modül | Ticaret yolu |
|--------|----------------|
| Sidebar | `resources/views/admin/partials/sidebar-nav.blade.php` |
| Routes | `routes/web.php` ~212–404 |
| Dashboard | `app/Http/Controllers/Admin/DashboardController.php` |
| Orders | `.../OrderController.php`, `OrderShipmentController.php` |
| Bulk + CSV | `.../BulkProductUpdateController.php` |
| Analytics | `.../AnalyticsController.php`, `SearchAnalyticsController.php` |
| Banners | `.../HomeBannerController.php` + models |
| Theme | `.../ThemeController.php` |
| Backups | `.../SiteBackupController.php` |
| Payment UI | `.../PaymentSettingsController.php` |
| Telegram | `.../TelegramIntegrationController.php` |
| Newsletter | `.../NewsletterController.php` |
| Email tpl | `.../EmailTemplateController.php` |
| Marketplace | `app/Http/Controllers/Admin/Marketplace/*` |
| References | `.../ProjectReferenceController.php` |
| AI | `.../AiController.php` |
| PageSpeed | `.../PageSpeedController.php` |
| Images | `.../ImageOptimizationController.php` |

Grup karşılıkları: `app/Http/Controllers/Admin/*`, `routes/admin.php`, `app/Support/Admin/Navigation.php`

---

## 5. Kabul kriterleri (bitti sayılması)

1. Ticaret sidebar’ındaki **her menü maddesinin** grupta çalışan bir ekranı vardır.
2. Sipariş: oluştur / düzenle / sil / hatırlat / kargo etiketi çalışır.
3. Entegrasyon: PayTR, Nkolay, Telegram form + test (dry-run güvenli) vardır.
4. Ana sayfa builder kaydı vitrinde görünür; Fynode layout kırılmaz.
5. Tema değişince yalnızca CSS değişkenleri etkilenir.
6. Analytics: ziyaret / arama / terk sepet listelenir.
7. Bülten: test + önizle + gönder; şablon create vardır.
8. Site yedek: oluştur + indir + geri yükle (super-admin).
9. Marka metinlerinde “kosarticaret / KOŞAR Ticaret” yoktur.
10. `php artisan test` yeşil; `npm run build` temiz; `/yonetim` smoke checklist geçer.

---

## 6. Çalışma günlüğü

| Tarih | Not |
|--------|-----|
| 2026-08-15 | Denetim tamam; P0–P3 plan yazıldı. Mevcut durum: çekirdek var, builder/tema/analytics/entegrasyon formları/yedek eksik. |
| | Sonraki iş: **P0 menü hizası → P1.1 sipariş derinliği** |
| 2026-08-15 | P0 menü smoke: sidebar 47 link, login sonrası GET hepsi **200**; 403/404/500/ROUTE_ERR yok. Brand leak yok. Sonraki: P1 galeri sil → mail şablon bağlama. |
| 2026-08-15 | P1: ürün galeri tek görsel sil (`products.gallery.destroy`, pivot detach). P1: `OrderMailService` + `order_status_updated` / `payment_reminder` şablon bağlama. |
| 2026-08-15 | P2.2 Tema: `ThemeSettings` + preset/yedek/sıfırla/önizleme cookie; vitrin yalnızca CSS değişken enjekte eder. Sonraki: site yedek. |
| 2026-08-15 | P2.3 Site yedek: `SiteBackupManager` (mysqldump + storage/public, opsiyonel media); upload/restore/delete; yalnızca super-admin. Sonraki: performans. |
| 2026-08-15 | P2.4 Performans: WebP kuyruk + PageSpeed audits tablosu/servis. Sonraki: DHL. |
| 2026-08-15 | P2.1 DHL: CarrierProvider (manual+dhl), plan/gönder/sync/etiket, LiveWriteGuard shipping kanalı; dry-run varsayılan. Sonraki: pazaryeri. |
| 2026-08-15 | P2.5 Pazaryeri derin UI: hazırlık, retry/toplu, sync log, lojistik CSV, mapping JSON, özellik eşleme, bağlantı test. Sonraki: P2.6 vitrin önizleme. |
| 2026-08-15 | P2.6 Vitrin önizleme: `admin.preview.start/stop`, `StorefrontPreview` cookie+session, RuntimeOverlay merge; kaydet temizler. Sonraki: P3 opsiyonel. |
| 2026-08-15 | P3 pompa seçici iptal (Grup ürün setine uymuyor). Font escape fix (`theme-tokens` `{!! !!}`). |
| 2026-08-15 | P3 AI: slug/meta/generate + OpenAI ayar ekranı (kapalı default). Parasut + iyzico iptal (Grup PayTR/NKolay). Parite P0–P3 kapanış. |
| 2026-08-15 | Cutover checklist: `CUTOVER-KOSARGRUP.md` + `.env.production.example`; yerel DB yedek + `npm run build`. Sonraki: hosting bilgisi / deploy. |
| 2026-08-15 | DirectAdmin yolları net: `deploy/DIRECTADMIN-CUTOVER.md` + Laravel GH Actions şablonu. WP live=`.../public_html`, repo=`/home/admin/repos/kosargrup-site`. |

---

## 7. Tek cümle karar

> Panel, kosarticaret ile **özellik olarak aynı seti** sunacak; veri modeli ve marka **Koşar Grup**’a uyarlanacak; vitrin Blade’i korunacak; eksik kutu kalmayacak.
