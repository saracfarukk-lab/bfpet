# Koşar Grup Laravel Geçiş Planı

## Amaç

`kosargrup.com` sitesini WordPress/WooCommerce bağımlılığı olmadan Laravel üzerinde yeniden kurmak.

- Mevcut Fynode temasına benzeyen özel ve hızlı vitrin
- Koşar Ticaret panelindeki çalışan özelliklerin Laravel’e uyarlanması
- Mevcut Koşar Grup satış, ödeme ve operasyon işlevlerinin korunması
- URL, içerik, meta, canonical, schema, yönlendirme ve medya adreslerinde ölçülebilir SEO kaybı olmaması
- Siparişlerin `panel.kosarvantilator.com` Ortak Panel’e gönderilmeye devam etmesi

Mutlak sıralama garantisi verilemez. Hedef, teknik SEO sinyallerini birebir koruyup geçiş dalgalanmasını en aza indirmektir.

## Kesin izolasyon kuralı

Yazma yapılabilecek tek klasör:

`C:\xampp\htdocs\kosargruppanelli`

Salt okunur kaynaklar:

- Gerçek Koşar Grup: `C:\xampp\htdocs\kosargrup\public_html (16)\public_html`
- Koşar Ticaret panel referansı: `C:\xampp\htdocs\kosarticaret\public_html (14)\public_html`

Kaynak klasörlerde dosya düzenleme/silme, veritabanı işlemi, Git işlemi veya yapılandırma değişikliği kesinlikle yapılmayacak.

## Doğrulanmış kaynak yapı

- Tema: Fynode 1.1.1 + Fynode Core + Elementor/Elementor Pro
- Mağaza: WooCommerce
- SEO: Rank Math + tema JSON-LD + özel MU-plugin SEO kuralları
- Yaklaşık 24 ürün, 28 sayfa, 209 içerik paketi ve 253 Elementor kaydı
- Ödeme: PayTR kart/EFT canlı; Nkolay dosyaları ve taksit override’ları ayrıca mevcut
- Türkiye ücretsiz kargo bölgesi
- Trendyol, Hepsiburada, api-isarud ve Ortak Panel entegrasyonları
- Toplu teklif, Telegram, kurumsal fatura, taksit, WhatsApp ve ödeme ikonları
- Yerel SQL snapshot’ları Mayıs 2026 tarihli; final geçiş için güncel canlı yedek gerekir
- Yerel uploads eksik; canlıdaki yaklaşık 255 MB medya alınmadan final görsel/SEO doğrulaması yapılamaz

## Laravel mimarisi

- Güncel kararlı Laravel, PHP 8.3 ve MySQL
- Blade/Vite tabanlı özel responsive vitrin
- Özel yönetim paneli
- Ayrı servis katmanları: katalog, içerik, SEO, ödeme, sipariş, kargo, bildirim, pazaryeri
- Queue ve Scheduler ile idempotent arka plan işleri
- Gizli anahtarlar `.env` veya şifreli ayarlarda; Git’e alınmayacak

## Yönetim paneli

- Dashboard
- Ürün, varyasyon, kategori, marka ve özellik
- Stok, fiyat ve kampanya
- Müşteri ve adres
- Sipariş, ödeme, kargo ve kurumsal fatura
- Kupon
- Sayfa, blog, medya ve menüler
- SEO meta, canonical, schema, sitemap ve 301 yönetimi
- Toplu alım teklifleri
- Kullanıcı, rol/yetki, ayar ve işlem logları
- Ortak Panel gönderim durumu ve manuel tekrar gönderme
- Trendyol, Hepsiburada, Pazarama, N11 ve Akakçe yönetimi

## Koşar Ticaret panel aktarımı

WordPress eklentisi doğrudan kopyalanmayacak; iş kuralları Laravel servislerine uyarlanacak.

- Kategori ve marka eşleme
- Zorunlu pazaryeri özellikleri
- Ürün gönderme/güncelleme
- Ürün bazlı ve genel fiyat marjları
- Fiyat/stok senkronu
- Sipariş çekme
- Pending/batch/job takibi ve retry
- Loglar
- Akakçe token korumalı XML feed

Koşar Grup’taki `api-isarud`, Trendyol/Hepsiburada MU-pluginleri ve Koşar Ticaret `kosar-pazaryeri` yetenekleri karşılaştırılıp tek entegrasyon katmanında birleştirilecek. Eski/çift entegrasyon bırakılmayacak.

Mevcut panelde arayüzü olup aktif cron’u olmayan genel stok senkronu ve henüz planlanan Akakçe sipariş API’si çalışan özellik gibi kabul edilmeyecek; uygulanırsa yeni özellik olarak ayrıca test edilecek.

## Tema

Canlı `kosargrup.com` görünümü referans alınacak:

- Üst duyuru şeridi
- Header, arama, hesap, sepet ve kategori menüsü
- Hero/banner
- Kategori vitrinleri
- İndirim, ücretsiz kargo ve taksit bilgili ürün kartları
- Güven, teknik destek ve sosyal kanıt blokları
- Ürün galeri ve detay sayfası
- Kategori filtre/sıralama ve uzun SEO içeriği
- Blog/rehber şablonu
- Footer ve mobil alt menü
- WhatsApp ve toplu teklif

Fynode veya Elementor kodu taşınmayacak. Görünüm özel Blade bileşenleriyle yeniden üretilecek.

## SEO kırmızı çizgileri

Önce canlı site URL baseline’ı alınacak:

- HTTP durum kodu
- title ve meta description
- H1
- canonical
- robots
- Open Graph
- JSON-LD schema
- breadcrumb
- iç linkler
- görsel adresleri

Aynen korunacak URL kalıpları:

- `/urun/{slug}/`
- `/urun-kategori/{slug}/`
- `/urun-etiket/{slug}/`
- Kök seviyedeki tüm blog/rehber slug’ları
- `/vantilator/`
- `/blog/` ve sayfalama
- `/hakkimizda/`
- `/iletisim/`
- Yasal sayfalar
- `/sepet/`
- `/odeme/`
- `/hesabim/`
- Sondaki `/` düzeni

Korunacak özel kurallar:

- D500 ve yanlış D750 URL 301’leri
- `/sanayi-tipi-vantilator/` hub yönlendirmesi
- Vantilatör ve sanayi kategori pillar canonical’ları
- Mevsimsel içerik canonical’ları
- Ürün FAQ çıktıları
- Aktif Rank Math yönlendirmeleri

Rank Math, tema ve MU-plugin tarafından yinelenen schema tek kaynağa indirilecek. Gizli H1 kopyalanmayacak; görünür tek H1 kullanılacak. Sitemap index çalışır hale getirilecek. Sepet, ödeme, hesap, filtre ve yinelenen parametreler noindex/engelli kalacak.

Eski medya URL’leri için dosyalar `public/wp-content/uploads` altında aynı göreli yollarla sunulacak.

## Veri aktarımı

Ana kaynaklar:

- `deploy/content-packs/*.json`
- WordPress/WooCommerce SQL snapshot
- Güncel canlı DB export
- Güncel canlı `wp-content/uploads`
- Rank Math post/term meta ve aktif redirects
- MU-plugin ile üretilen kategori içerikleri ve SEO kuralları

Aktarılacak:

- Ürün, varyasyon, SKU, fiyat, stok, özellik, kategori, marka ve görsel
- Sayfa ve blog içerikleri
- SEO meta ve yönlendirmeler
- Müşteri, adres ve parola uyumluluğu
- Sipariş geçmişi ve sipariş kalemleri
- Kupon, teklif ve gerekli operasyonel eşlemeler

SQL dosyaları PII ve gizli anahtar içerebilir; Git’e/public dizine konmayacak.

## Ödeme ve operasyon

- PayTR iframe/token/callback Laravel servisi
- İmza doğrulama ve tekrar callback koruması
- PayTR EFT
- Güncel canlı kullanım doğrulanırsa Nkolay
- Taksit tablosu
- Stok rezervasyonu
- Türkiye ücretsiz kargo ve badge
- E-posta ve Telegram bildirimi
- Kurumsal fatura
- Toplu alım teklifi
- Başarılı/bekleyen/yönetim siparişlerini Ortak Panel’e gönderme
- Ortak Panel retry, hata ve manuel tekrar gönderme

Mevcut “5.000 TL ücretsiz kargo” schema metni ile gerçek kargo ayarı arasındaki tutarsızlık canlı ayar doğrulanarak giderilecek.

## Uygulama sırası

1. İzole Laravel iskeleti, Git ignore, ortam doğrulaması ve auth
2. Veri modeli ve temel yönetim paneli
3. Ürün/kategori/blog içerik altyapısı
4. Canlı temaya benzeyen responsive frontend
5. URL baseline, SEO renderer, schema, sitemap, robots ve redirects
6. Sepet, müşteri, sipariş ve stok
7. PayTR/Nkolay, kargo, taksit, fatura ve bildirimler
8. Ortak Panel entegrasyonu
9. Tek pazaryeri servis katmanı ve tüm entegrasyonlar
10. WordPress/WooCommerce içerik ve operasyon verisi importu
11. URL/SEO ve görsel fark testleri
12. Ödeme, sipariş, stok ve pazaryeri testleri
13. Güncel canlı yedek + delta import ve kontrollü geçiş hazırlığı

## Tamamlanma kriterleri

- Kaynak projelerde değişiklik yok
- Eski public URL’lerin tamamı aynı 200/301 davranışını veriyor
- Title/H1/canonical/schema baseline farkları onaylı veya sıfır
- Sitemap ve robots hatasız
- Görseller aynı URL’lerde
- Sepet ve ödeme uçtan uca çalışıyor
- Ortak Panel sipariş alıyor
- Pazaryeri işlemleri kontrollü test ürünü/siparişiyle doğrulanmış
- 404/500 raporu temiz
- Mobil ve masaüstü görsel regresyon testleri tamamlanmış
