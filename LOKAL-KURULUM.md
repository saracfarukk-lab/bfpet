# BF Pet B2B — Lokal kurulum (Windows)

Bu kurulum yalnızca bilgisayarınızda çalışır; canlı siteye, ödeme sağlayıcılarına ve
pazaryerlerine hiçbir şey yazmaz (`KOSAR_ALLOW_LIVE_WRITES=false`, e-postalar `storage/logs` içine yazılır).
Veritabanı olarak tek dosyalık SQLite kullanılır (`database\database.sqlite`), MySQL gerekmez.

## 1. Gerekenler (bir kez)

PowerShell'i açıp:

```powershell
winget install PHP.PHP.8.3
winget install Composer.Composer
winget install OpenJS.NodeJS.LTS
winget install Git.Git
```

Sonra PowerShell'i kapatıp yeniden açın. `php -v`, `composer -V`, `node -v` komutları sürüm göstermeli.

PHP'nin `php.ini` dosyasında (yerini `php --ini` gösterir) şu satırların başındaki `;` işaretini kaldırın:

```
extension=pdo_sqlite
extension=sqlite3
extension=mbstring
extension=intl
extension=fileinfo
extension=openssl
extension=curl
extension=zip
```

## 2. Projeyi indirme

```powershell
cd "C:\Users\sarac\Bayii Portalı"
git clone -b claude/project-thread-1t11st https://github.com/saracfarukk-lab/bfpet.git .
```

## 3. Kurulum

```powershell
powershell -ExecutionPolicy Bypass -File .\kurulum-windows.ps1
```

Betik `.env` dosyasını hazırlar, paketleri kurar, veritabanını oluşturur, örnek ürünleri ve
demo hesapları ekler, arayüz dosyalarını derler.

## 4. Çalıştırma

`baslat.bat` dosyasına çift tıklayın (veya `php artisan serve`). Tarayıcıda:

| Sayfa | Adres |
|---|---|
| Toptan Alım (B2B) | http://127.0.0.1:8000/toptan/ |
| Bayi girişi | http://127.0.0.1:8000/hesabim/giris/ |
| Bayi başvurusu | http://127.0.0.1:8000/hesabim/kayit/ |
| Yönetim paneli | http://127.0.0.1:8000/yonetim/giris |

## Demo hesaplar (yalnızca lokal)

Parola hepsinde: `BfPet-Lokal-2026`

| Hesap | E-posta | Ne görür |
|---|---|---|
| Yönetici | yonetici@bfpet.test | Panel; bayi onayı, fiyat, cari limit |
| Onaylı bayi | bayi@bfpet.test | Bayi fiyatları (%15 iskonto), 50.000 ₺ cari limit, toplu sipariş |
| Onay bekleyen bayi | bekleyen@bfpet.test | Fiyat görmez, sipariş veremez |

Giriş yapmamış ziyaretçi ürünleri görür ama hiçbir yerde fiyat görmez; sepet ve ödeme sayfaları
giriş sayfasına yönlendirir.

## Nasıl çalışır

- **Toptan Alım sayfası (`/toptan/`)**: ürün kodu, ad, stok ve bayi fiyatı tablosu. Onaylı bayi adet
  girip "Seçilenleri sepete ekle" ile toplu sipariş verir; ziyaretçi "Bayilere özel" yazısını görür.
- **Bayi başvurusu**: firma unvanı, vergi dairesi ve vergi no zorunlu; hesap "onay bekliyor" açılır.
- **Onay**: Yönetim > Müşteriler > "Onay bekleyen bayiler" > Onayla. Onaylanan bayi "Bayi" grubuna girer.
- **Bayi fiyatı**: Bayi grubunun iskonto oranı veya ürüne özel fiyat; her zaman en düşük fiyat uygulanır.
- **Cari hesap**: müşteri sayfasında cari limit tanımlanır; bayi ödemede "Cari hesaba yaz" seçebilir, limit aşılamaz.
- Bayi modunu kapatmak (herkese fiyat göstermek) için `.env` içinde `B2B_DEALER_MODE=false`.

## Marka bilgileri (BF Pet)

Firma adı, logo, iletişim ve sosyal medya bilgileri tek yerde toplanır: `.env` içindeki
`BFPET_*` satırları (varsayılanlar `config/kosar.php` en üstündeki `$marka` dizisinde).
Boş bırakılan telefon, e-posta, adres, WhatsApp ve sosyal medya alanları sitede hiç gösterilmez.

| Satır | Ne işe yarar |
|---|---|
| `BFPET_FIRMA_ADI` | Logo yazısı, sayfa başlıkları, e-postalar, panel başlığı |
| `BFPET_TELEFON`, `BFPET_MOBIL`, `BFPET_EPOSTA`, `BFPET_ADRES` | Alt bilgi ve İletişim sayfası |
| `BFPET_WHATSAPP` | WhatsApp butonu (ülke kodlu, sadece rakam: 905xxxxxxxxx) |
| `BFPET_LOGO_URL`, `BFPET_FAVICON_URL` | Logo ve sekme simgesi (`public\images\brand\`) |
| `BFPET_INSTAGRAM_URL` vb. | İletişim sayfasındaki sosyal medya ikonları |

Telefon, e-posta, adres ve WhatsApp panelde **Ayarlar** ekranından da değiştirilebilir.
Varsayılan değerler bfpet.com.tr'deki bilgilerdir; logo ve favicon da oradan alındı
(`public\images\brand\bfpet-logo.png`, `bfpet-favicon.png`). `.env` değiştirdikten sonra
`php artisan config:clear` çalıştırın.

## Sıfırdan başlamak

```powershell
Remove-Item database\database.sqlite
powershell -ExecutionPolicy Bypass -File .\kurulum-windows.ps1
```
