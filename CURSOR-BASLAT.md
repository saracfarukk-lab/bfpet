# Cursor’da Başlatma Talimatı

## 1. Açılacak proje

Cursor’da:

`File → Open Folder → C:\xampp\htdocs\kosargruppanelli`

Yalnızca bu klasörü çalışma alanı olarak açın.

Kaynak klasörleri ayrıca çalışma projesi olarak açmayın:

- `C:\xampp\htdocs\kosargrup\public_html (16)\public_html`
- `C:\xampp\htdocs\kosarticaret\public_html (14)\public_html`

Yeni projedeki ajan bu iki yolu gerektiğinde salt okunur inceleyebilir.

## 2. Model seçimi

Auto kullanmayın.

### Ana kurulum ve kritik mimari

**Opus 5 High**

Şunlar için kullanın:

- Laravel’in ilk kurulumu ve mimari kararlar
- WordPress/WooCommerce veri dönüşümü
- SEO URL/canonical/schema geçişi
- PayTR/Nkolay
- Ortak Panel
- Pazaryeri entegrasyonları

İlk sohbet mutlaka bu modelle başlatılsın.

### Kodlama, test ve hata düzeltme

**GPT-5.6 Sol Medium**

Şunlar için kullanın:

- Planın sonraki maddelerini uygulama
- Test yazma ve çalıştırma
- PHP/Laravel hata ayıklama
- SEO fark raporlarını düzeltme
- Opus tarafından yapılan kritik kodu ikinci kez kontrol etme

### Küçük görsel işler

**Composer 2.5 Fast**

Yalnızca şunlar için:

- Küçük CSS düzenlemeleri
- Metin/boşluk/renk ayarı
- Basit Blade bileşeni rötuşu

Ödeme, SEO, veri importu, sipariş veya pazaryeri kodunda kullanılmasın.

## 3. İlk sohbete yazılacak mesaj

Aşağıdaki metni yeni Cursor sohbetine aynen yapıştırın:

> `PROJE-PLANI.md` dosyasını tamamen oku ve planı uygulamaya başla.  
> Yazma yapılabilecek tek yer `C:\xampp\htdocs\kosargruppanelli`.  
> `C:\xampp\htdocs\kosargrup\public_html (16)\public_html` gerçek Koşar Grup kaynağıdır ve yalnızca salt okunur incelenebilir.  
> `C:\xampp\htdocs\kosarticaret\public_html (14)\public_html` panel referansıdır ve yalnızca salt okunur incelenebilir.  
> Bu iki kaynak projede hiçbir dosya, veritabanı, ayar veya Git değişikliği yapma.  
> Önce Laravel iskeleti, izolasyon kontrolü, ayrı veritabanı hazırlığı ve temel auth/panel aşamasını tamamla. Sonra plandaki sırayla devam et.  
> kosargrup.com’a ait ürün, içerik, SEO, URL, yönlendirme, medya ve satış işlevlerinin tamamı korunacak. Fynode temasına benzeyen özel responsive Blade tema hazırlanacak.  
> Her aşamada testleri çalıştır; kritik bir kullanıcı tercihi gerekmedikçe durma. Canlı siteye, hosting’e veya gerçek pazaryeri/ödeme API’lerine yazma.

## 4. Çalışma düzeni

- Aynı anda iki farklı modelin kod yazmasına izin vermeyin.
- Opus bir ana aşamayı bitirdikten sonra GPT-5.6 Sol ile kontrol/test yaptırın.
- Her yeni sohbette `@PROJE-PLANI.md` dosyasını ekleyin.
- Ajan “tamamlandı” dediğinde test çıktısı ve eksik maddeleri sorun.
- Canlı API anahtarlarını sohbet mesajına yazmayın; daha sonra `.env` içine elle girin.
- Gerçek ödeme, pazaryeri gönderimi ve canlı geçiş ancak ayrı onayınızla yapılmalı.

## 5. Önerilen sohbet sırası

1. Opus 5 High — Laravel kurulum, veri modeli, panel ve temel tema
2. GPT-5.6 Sol Medium — kod/test kontrolü ve eksik düzeltme
3. Opus 5 High — SEO/veri importu/ödeme/pazaryeri
4. GPT-5.6 Sol Medium — uçtan uca test ve güvenlik kontrolü
5. Composer 2.5 Fast — yalnızca son görsel rötuşlar

## 6. Gerekli ek kaynak

Geliştirme yerel snapshot ile başlayabilir. Tam ve güvenli bitiş için daha sonra:

- Güncel canlı WordPress veritabanı yedeği
- Canlı `wp-content/uploads` klasörünün tam kopyası
- PayTR/Nkolay test bilgileri
- Pazaryeri test veya kontrollü erişim bilgileri
- Ortak Panel API anahtarı

gerekecektir. Bu bilgiler Git’e eklenmemelidir.
