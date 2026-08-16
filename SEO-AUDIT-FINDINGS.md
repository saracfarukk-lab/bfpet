# SEO denetim bulguları — Koşar Grup Laravel (2026)

Son güncelleme: 2026-08-15  
Hedef: Canlı cutover öncesi Google Product / Merchant / genel SEO hazırlığı.

## Özet karar

**İleri seviye altyapı var** (Rank Math import, canonical, schema graph, sitemap, redirect matrisi, filtre noindex).  
**2026 “canlıya hazır” için P0/P1 kod işleri kapatıldı.** Staging’de `KOSAR_FORCE_NOINDEX=true` zorunlu; canlıda `false` + `KOSAR_CANONICAL_HOST=https://kosargrup.com`.  
Canlı DNS/docroot ve GSC sitemap swap **manuel** (`CUTOVER-KOSARGRUP.md`); `kosar:cutover-check` env gate raporlar, `.env` değiştirmez.

---

## Bu turda düzeltilenler (P0 / P1 / P2)

| Konu | Durum |
|------|--------|
| Product `aggregateRating` | Eklendi (`review_count` > 0) |
| Offer `priceValidUntil` | Eklendi (`KOSAR_OFFER_PRICE_VALID_DAYS`, varsayılan 365) |
| Product `image` çoklu galeri | Eklendi |
| Fiyatsız Offer | Artık yayınlanmıyor |
| Varyasyon `AggregateOffer` | `lowPrice` / `highPrice` / `offerCount` |
| Bireysel `Review` JSON-LD | Onaylı yorumlardan |
| Staging `KOSAR_FORCE_NOINDEX` | robots `Disallow: /` + meta `noindex,nofollow` |
| Host ≠ canonical (prod) | Otomatik noindex (local/testing hariç) |
| Filtre URL robots | `noindex, follow` (link equity korunur) |
| Absolute canonical host lock | `CanonicalPolicy::fromMeta` → path + `KOSAR_CANONICAL_HOST` |
| Fake “sepete eklendi” social proof | Kaldırıldı |
| `TrackVisitorSession` bot/sitemap skip | Eklendi |
| Branded 404 | `noindex, follow`, HTTP 404 |
| Breadcrumb UI ↔ schema title | `breadcrumb_title` |
| Boş etiket arşivi | `noindex, follow` |
| Tag sitemap | `sitemap-tags.xml` — yalnızca ürünü olan + indexable |
| GSC meta slot | `GOOGLE_SITE_VERIFICATION` → `google-site-verification` |
| Cutover SEO env gate | `kosar:cutover-check` tablo + uyarılar |
| `og:image:width/height` | Media boyutları veya default 1200×630 |
| `twitter:site` | `KOSAR_TWITTER_SITE` (opsiyonel) |
| Kategori `ItemList` | Mevcut sayfa ürünleri + `CollectionPage` |
| `schema_override` / `schema_additional` / `twitter_card` | SeoMeta’dan okunur (sanitize) |
| LCP preload | Anasayfa hero + ürün galeri stage (`@stack('head')`) |
| Pagination page>1 | `noindex, follow` (kategori / blog / post kategori) |

---

## Zaten güçlü olanlar

- Tek H1 politikası, trailing slash, Rank Math title verbatim
- Canonical host sabitleme (`CanonicalUrl`)
- Filtre/sort query → noindex + temiz canonical
- MerchantReturnPolicy + OfferShippingDetails (ücretsiz kargo açıkken)
- GTIN / brand / SKU / MPN / FAQPage
- Legacy WP 301/410 matrisi, slug değişiminde redirect
- Sitemap index + noindex ürün/sayfa dışlama
- `robots_disallow` WooCommerce tarzı parametreler
- Pagination `rel` prev/next + pretty `/page/N/` (**page>1 → `noindex, follow`**; self-canonical + prev/next korunur; sayfa 1 indexable)

---

## Kalan (manuel / isteğe bağlı)

| Öncelik | Konu | Not |
|---------|------|-----|
| P1 ops | Canlı `.env` flip | `FORCE_NOINDEX=false` + `CANONICAL_HOST` — hosting; kod yapmaz |
| P1 ops | GSC sitemap swap | Eski WP sitemap kaldır → `sitemap_index.xml` |
| P1 ops | GSC site doğrulama | `GOOGLE_SITE_VERIFICATION=` doldur **veya** DNS/HTML dosyası |
| P2 | Meta description 155 kırpma | Google zaten kısaltır |
| P2 | RUM / web-vitals | İsteğe bağlı |

---

## Canlı cutover checklist (SEO)

1. Staging: `KOSAR_FORCE_NOINDEX=true` (veya host mismatch)
2. Canlı `.env`:
   - `KOSAR_CANONICAL_HOST=https://kosargrup.com`
   - `KOSAR_FORCE_NOINDEX=false`
   - isteğe bağlı `GOOGLE_SITE_VERIFICATION=...`
3. Cutover sonrası:
   - `https://kosargrup.com/robots.txt` → Allow + Sitemap
   - Rich Results Test: örnek ürün
   - GSC: WP sitemap kaldır → `https://kosargrup.com/sitemap_index.xml` gönder
4. Eski WP URL 301 smoke

Doğrulama: `php artisan kosar:cutover-check` (SEO env tablosu + uyarılar).

---

## Testler

`tests/Feature/Seo/SeoRendererTest.php` — 404, boş tag, breadcrumb, tag sitemap, GSC meta.  
`tests/Feature/Console/CutoverCheckCommandTest.php` — cutover gate.

```bash
php artisan test --filter=SeoRendererTest
php artisan test --filter=CutoverCheckCommandTest
```
