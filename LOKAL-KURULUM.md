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
extension=gd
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
| Saha siparişi (`saha-baslat.bat`) | http://127.0.0.1:8001/saha |

## Demo hesaplar (yalnızca lokal)

Parola hepsinde: `BfPet-Lokal-2026`

| Hesap | E-posta | Ne görür |
|---|---|---|
| Yönetici | yonetici@bfpet.test | Panel; bayi onayı, fiyat, cari limit |
| Saha personeli | saha@bfpet.test | Yalnızca saha sipariş ekranı |
| Onaylı bayi | bayi@bfpet.test | Bayi fiyatları (%15 iskonto), 50.000 ₺ cari limit, toplu sipariş |
| Onay bekleyen bayi | bekleyen@bfpet.test | Fiyat görmez, sipariş veremez |

Giriş yapmamış ziyaretçi ürünleri görür ama hiçbir yerde fiyat görmez; sepet ve ödeme sayfaları
giriş sayfasına yönlendirir.

## Saha sipariş ekranı

1. `saha-baslat.bat` dosyasına çift tıklayın. Pencerede bilgisayarın IP adresi görünür.
2. Aynı Wi-Fi ağındaki telefonda `http://BILGISAYAR-IP:8001/saha` adresini açıp saha hesabıyla girin.
3. **Yeni cari kaydet** ile firma, yetkili, vergi ve adres bilgilerini girin. Kaydedince o müşteriye özel
   resimli sipariş listesi açılır (kayıtlı müşteri için listeden seçin).
4. Ürünleri resimden seçip adet girin, **Siparişi gözden geçir** ile ödeme şeklini seçip kaydedin.

- Ofis siparişi Yönetim > Siparişler ekranında "Saha" kanalıyla görür. Tahsilatlı sipariş "Beklemede",
  cari hesaba yazılan sipariş "Hazırlanıyor" açılır. Cari limit aşılamaz.
- Sahada açılan cari onaylı bayi olur ve bayi fiyatını görür. Yönetici onayı istenirse `.env` içine
  `SAHA_CARI_OTOMATIK_ONAY=false` yazın.
- Yeni personel: Yönetim > Kullanıcılar > yeni kullanıcı, rol **Saha Satış**.
- Girilen adetler telefonda saklanır; kaydetmek için telefonun bu bilgisayara ulaşabilmesi gerekir.
- Ürünler, fiyatlar ve resimler `php artisan bfpet:katalog-aktar` ile gelir (22.12.2026 tarihli
  bfpet.com.tr kataloğu). Sitede stok adedi yayınlanmadığı için yalnızca var/yok bilgisi tutulur.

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
