# Canlı site eksikleri — kosargrup.com vs Laravel

Tarih: 15 Ağustos 2026  
Kaynak: [kosargrup.com](https://kosargrup.com/) (canlı WP) ile yerel vitrin (`kosargrup_panel`).  
Kapsam: vitrinin canlıyla **eksiksiz** görünmesi ve çalışması. DNS, WP klasörü ve canlı yazma bayrakları bu listede **yapılacak iş** olarak durur; açık onay olmadan uygulanmaz.

Özet: katalog (10 ürün, fiyat, title, barkod), blog (223 yazı), yasal sayfalar ve ana SEO iskeleti yerinde. Eksikler çoğunlukla **menü/footer, WhatsApp, çerez, ürün sayfası widget’ları, ölçüm kodları ve ödeme geçişi**.

---

## 1. Vitrin kırıkları (önce bunlar)

Canlı anasayfayı açınca hemen fark edilenler.

### 1.1 Header menü yanlış / eksik

Canlı: Anasayfa · Ürünler → Vantilatör → 5 alt kategori · Hakkımızda · **Blog** · İletişim.

Laravel’de:

- **Blog** importta `Bağlantı` olup `/` adresine gidiyor. `blog` sayfası `skip_page_slugs` içinde olduğu için `pageMap` boş kalıyor; archive `/blog/` bağlanmamış.
- Header dropdown **tek seviye**. Ürünler altında yalnızca “Vantilatör” görünür; canlıdaki 5 alt kategori (üçüncü seviye) düşüyor. `Navigation` `children.children` yüklemiyor; Blade da iç içe menü basmıyor.
- Mobil panel aynı şekilde torun kategorileri göstermiyor.

Yapılacak: Blog’u `/blog/` yap; menü importunda atlanan sayfa/archive’ı özel çöz; mega menüyü 3 seviyeye çıkar.

### 1.2 Footer canlı kolonlarla uyuşmuyor

Canlı 4 kolon:

| Kolon | İçerik |
| --- | --- |
| İletişim | Tel **0212 634 86 47**, mobil **0534 345 10 73**, e-posta, adres |
| Site Haritası | Anasayfa, SSS, Hakkımızda, İletişim |
| Ürünlerimiz | Kategori linkleri |
| Kurumsal | Mesafeli satış, KVKK, iptal/iade, gizlilik, **Çerez Ayarları** |

Laravel: kısa hakkımızda metni · kategori listesi · footer menü (Site Haritası, üstelik Anasayfa “Bağlantı”) · Destek (Hesabım / Sepet / sabit hat). **Mobil numara, e-posta, adres, yasal menü yok.** `menu_locations.footer` yalnızca `site-haritasi` eşleşince duruyor; `kurumsal` menü hiç import edilmiyor.

Yapılacak: ikinci footer menüsü (veya iki widget); iletişim bloğunu canlıdaki gibi doldur.

### 1.3 WhatsApp / Joinchat yok

Canlı: [Joinchat](https://kosargrup.com/) balonu + karşılama metni, numara **0534 345 10 73**. Ürün sayfasında ayrıca “WhatsApp’tan sipariş” stili (`.orderon-whatsapp`).

Laravel: `KOSAR_WHATSAPP_NUMBER` boş. FAB ve mobil 5. sekme bu yüzden görünmüyor / Teklif’e düşüyor. Joinchat sohbet UI’si yok (düz `wa.me` linki yeterli olabilir; numara şart).

Yapılacak: `.env`’e numarayı yaz; ürün sayfasına WhatsApp CTA; isteğe bağlı karşılama metni.

### 1.4 Mobil alt bar farklı

Canlı (4): **MAĞAZA · ARA · HESABIM · KATEGORİLER**  
Laravel (5): Ana sayfa · Ara · Sepet · Hesap · WhatsApp/Teklif

Yapılacak: etiket ve hedefleri canlıya hizala (Mağaza → `/urun-kategori/vantilator/` veya `/magaza/` 301; Kategoriler → kategori paneli).

### 1.5 Çerez bandı yok

Canlı altta çerez metni + **Kabul et** + footer **Çerez Ayarları** (ayrı sayfa değil; `/cerez-politikasi/` 404). Laravel’de banner, tercih kaydı ve KVKK/gizlilik ile bağ yok.

Yapılacak: onay bandı + “ayarları aç” (basit localStorage yeterli; CookieYes kopyalamaya gerek yok).

### 1.6 Favicon / tarayıcı ikonu yok

`site/layouts/app.blade.php` içinde `rel="icon"` yok. Canlı WP favicon basıyor.

---

## 2. Anasayfa ve kategori görünümü

### 2.1 Hero overlay metinleri gizli

Canlı H1 ve danışmanlık satırları slider üzerinde görünür; **Uzmanla Görüşün / Teklif Alın** butonları var.  
Laravel’de aynı metinler `sr-only` (yalnızca ekran okuyucu). Görsel olarak slider görseline güveniliyor.

Yapılacak: canlıdaki overlay + CTA’ları Blade’e almak (görselde yazı zaten varsa çift basmamak için kontrol).

### 2.2 Kategori sıralama / sayfalama

Canlı varsayılan **8 ürün/sayfa**; ekstra sıralar: en çok satılan, ortalama puan.  
Laravel varsayılan **24**; sıralar: featured / yeni / fiyat. Satış ve puan alanı yok.

Yapılacak: varsayılanı 8 yap (görünüm). “En çok satılan / puan” ya atlanır ya da sipariş sayısından türetilir — sahte puan basma.

Kategori uzun SEO metni (`vantilator` ~25 KB) ve H1 **Vantilatör Fiyatları ve Modelleri** import edilmiş; bu kısım tamam.

---

## 3. Ürün sayfası (Aero Mini referans)

Canlı: [Aero Mini 12](https://kosargrup.com/urun/kosar-aeromini-12-ev-tipi-vantilator-sarhos-model-9-hiz-kumandali/)

| Canlı | Laravel |
| --- | --- |
| Sepete ekle, Hemen Al, teklif | Var |
| Açıklama / Taksit / SSS sekmeleri | Var |
| Galeri, SKU, kargo, stok | Var |
| **Soru sorun** (Contact Form 7) | Yok |
| **Paylaş** (sosyal) | Yok |
| **Bu ürün N kişinin sepetine eklendi** | Yok |
| WhatsApp sipariş | Yok |
| Taksit: Axess/Bonus/… 6–9 ay **komisyonlu** toplam | Eşit taksit, “komisyon eklenmez” (bilinçli kural) |

Yapılacak: soru formu (mevcut iletişim/CF altyapısı), paylaş linkleri, isteğe bağlı sosyal kanıt. Banka POS tablosunu birebir kopyalamak PayTR oranlarına bağlı; şu anki eşit taksit plan kuralına uygun — değiştirmek ayrı onay.

---

## 4. SEO / ölçüm (geçişte kayıp olur)

Son turda kapananlar (tekrar iş değil): `/magaza/` 301, `/?s=` → `/ara`, robots sorgu `Disallow`, Organization logo/adres, ürün `gtin`, panel SEO özeti.

Hâlâ açık:

- **Google tag** canlıda var, Laravel’de yok: Site Kit `GT-NMDN6V9S`, Ads `AW-18107511707`, Consent Mode (EU `denied`). Geçişte analitik ve dönüşüm kopar.
- `robots` meta canlıda `index, follow, max-snippet:-1, max-video-preview:-1, max-image-preview:large`; Laravel `index, follow`.
- Schema `sameAs` boş (`KOSAR_SAME_AS`). Canlı iletişimde “Bizi takip edin” var; net Facebook/Instagram URL’si HTML’de zayıf — panelden doldurulmalı, uydurulmamalı.
- Rank Math `max-image-preview` vb. gelişmiş robots yok (düşük etki).

Yapılacak: GTM/gtag + consent (çerez bandıyla birlikte); `sameAs` gerçek hesaplarla; isteğe bağlı robots max-* ekleri.

---

## 5. Ticaret ve operasyon (vitrin “eksiksiz” olsa da kesilemez)

Bunlar anasayfa kopyası değil; **canlı kesiş** için şart. Bayraklar kapalı, anahtarlar boş — doğru.

- PayTR / Nkolay: `PAYTR_MERCHANT_*` boş, `PAYTR_TEST_MODE=true`, `KOSAR_ALLOW_PAYMENT_LIVE=false`.
- Ortak Panel, pazaryeri, Telegram/e-posta bildirim: canlı HTTP kapalı, çoğu anahtar boş.
- Checkout simülasyon var; gerçek tahsilat yok.

Yapılacak: anahtarları panele/env’e (Git’e değil); sandbox sipariş; sonra ayrı onayla canlı bayrak.

---

## 6. Bilinçli fark / düşük öncelik

Birebir Fynode/Elementor hedef değil; plan Blade yeniden üretim.

- Tek JSON-LD `@graph` vs canlıda 2–3 script — bilinçli sadeleştirme.
- LiteSpeed, WooCommerce JS, Elementor CSS taşınmayacak.
- Favoriler / karşılaştırma sayfaları canlıda atlanmış (`skip_page_slugs`); Laravel’de yok — bilinçli.
- `/?s=` yerine `/ara/?q=` — doğru 301.
- Taksit komisyonsuz kuralı canlı POS tablosundan farklı olabilir; iş kuralı olarak kalabilir.
- Testimonials hardcoded (Ahmet Yılmaz) — canlıda da aynı blok, WooCommerce yorumu değil.

---

## 7. Zaten yerinde (bu turda tekrar etme)

- 10 ürün, fiyatlar (Aero Mini 4199, Silent Air 3999, KSV serisi), barkod, Rank Math title.
- 223 yazı, 22 yayındaki sayfa (iletişim, KVKK, mesafeli, iade, gizlilik, SSS, hakkımızda…).
- Medya: `public/wp-content/uploads` içinde ~419 dosya.
- Trailing slash, canonical host `https://kosargrup.com`, sitemap + `sitemap_index.xml`.
- Duyuru şeridi, ürün kartı (indirim / ücretsiz kargo / 3 taksit), trust blokları, anasayfa rayları ve spotlar.
- Sepet, hesap, teklif, iletişim formu altyapısı (görünüm/footer eksik olsa da route var).

---

## Uygulama sırası (onaysız DNS/ödeme yok)

1. Menü: Blog `/blog/`, 3 seviye Ürünler, kurumsal footer + iletişim kolonları.  
2. `KOSAR_WHATSAPP_NUMBER=05343451073` (veya `905343451073`) + ürün CTA.  
3. Mobil bar + çerez bandı + favicon.  
4. Hero overlay / kategori `per_page=8`.  
5. Ürün: soru sor, paylaş, WhatsApp.  
6. Gtag + consent (çerezle).  
7. Ayrı onay: PayTR/Nkolay test, Ortak Panel, kesiş.

1–5 vitrini canlıya yaklaştırır. 6–7 kesiş paketidir.
