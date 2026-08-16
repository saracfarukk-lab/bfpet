# Panel denetim bulguları — staging

**Tarih:** 2026-08-15  
**Ortam:** https://laravel.kosargrup.com  
**Smoke:** `deploy/staging-panel-smoke.sh` → **47/47 Navigation GET = 200**

---

## P0 — Canlıyı / günlük operasyonu bloke

| Alan | Kanıt | Durum |
|------|--------|--------|
| Manuel sipariş oluştur (`/yonetim/siparisler/yeni`) | HTTP **500** — `Product::catalogPrice()` → `type` null (`hasVariations()` on null). Create sorgusu `type` kolonunu seçmiyordu. | **Düzeltildi** — staging’de yeniden **200** (`BYTES≈42k`) |

---

## P1 — Operasyon / kullanılabilirlik

| Alan | Kanıt | Öncelik / not |
|------|--------|----------------|
| Ana sayfa düzenleyici görsel seçici | URL yapıştırma var; medya picker yok | P1 UX — Medya’dan URL kopyala çalışıyor |
| Telegram canlı | `KOSAR_ALLOW_NOTIFICATIONS_LIVE=false` — test ekranı 200 | Beklenen; canlı cutover’da açılacak |
| SMTP | `MAIL_HOST` boş | P1 — sipariş maili için staging’de yapılandır |
| PayTR | panel form 200; `KOSAR_PAYTR_ENABLED=false` | Nkolay aktif; PayTR isteğe bağlı |
| Ürün edit URL | `/urunler/{id}/edit` (Türkçe `duzenle` değil) | Bilgi — kırık değil |

---

## P2 — Parite / derinlik (PANEL-PARITE + smoke)

| Alan | Not |
|------|-----|
| Pazaryeri derin UI | Menü 200; readiness/listings P2 |
| Referans projeler vitrin bölümü | Admin CRUD var; anasayfa spot’u ayrı |
| Kargo etiketi PDF derinliği | HTML etiket 200; PDF derinleşebilir |
| Dashboard grafik / ziyaretçi kartı | P5 |
| Vitrin önizleme start/stop | Parite P2 |
| Parasut | Grup için opsiyonel / iptal |

---

## Ops senaryo özeti (Katman 2)

| # | Senaryo | Sonuç |
|---|---------|--------|
| 1 | Ürün düzenle | `/urunler/20/edit` → **200** |
| 3 | Ana sayfa düzenleyici | **200** (hero/yorum/trust alanları mevcut) |
| 5–6 | Sipariş göster/düzenle/etiket | **200** |
| 7 | Ödeme Nkolay/PayTR | **200** |
| 8 | Telegram | **200** |
| 11 | Medya | **200** |
| 12 | Yönlendirmeler | **200** |
| — | Sipariş yeni | **500 → fix** |

---

## Tekrar smoke

```bash
scp deploy/staging-panel-smoke.sh root@SERVER:/tmp/
ssh root@SERVER 'bash /tmp/staging-panel-smoke.sh'
# ayrıca: curl authenticated /yonetim/siparisler/yeni → 200 beklenir
```
