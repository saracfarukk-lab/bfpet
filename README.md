# Koşar Grup Laravel Panel

`kosargrup.com` sitesinin WordPress/WooCommerce bağımlılığı olmadan Laravel üzerinde
yeniden kurulması. Kapsam ve aşama sırası için `PROJE-PLANI.md` dosyasına bakın.

- Laravel 13 · PHP 8.3 · MySQL/MariaDB
- Blade + Vite + Tailwind 4 ile özel vitrin ve yönetim paneli
- Fynode temasına görsel olarak denk, ancak Fynode/Elementor kodu içermeyen tema

## Kesin izolasyon kuralı

Yazma yapılabilecek tek klasör bu depodur.

Aşağıdaki kaynaklar **yalnızca salt okunur** incelenir; dosya, veritabanı, ayar veya
Git değişikliği yapılmaz:

| Kaynak | Yol |
| --- | --- |
| Gerçek Koşar Grup sitesi | `C:\xampp\htdocs\kosargrup\public_html (16)\public_html` |
| Koşar Ticaret panel referansı | `C:\xampp\htdocs\kosarticaret\public_html (14)\public_html` |

Kural üç katmanda zorlanır:

1. **MySQL yetkileri** — uygulama kullanıcısının kaynak veritabanlarında yalnızca
   `SELECT` yetkisi vardır.
2. **`ReadOnlyConnectionGuard`** — `read_only` işaretli bağlantılarda `SELECT`/`SHOW`
   dışındaki her ifadeyi (ve `SELECT ... INTO OUTFILE` gibi gizli yazmaları) istisna
   fırlatarak durdurur.
3. **`php artisan kosar:doctor`** — her iki katmanın da gerçekten çalıştığını
   kanıtlayan canlı bir yazma denemesi yapar.

## Güvenlik sigortaları

Ödeme, pazaryeri, Ortak Panel ve bildirim kanalları **varsayılan olarak kapalıdır**.
Kapalıyken ilgili servis gerçek HTTP isteği atmaz; isteği `storage/logs/safety.log`
dosyasına yazıp "dry run" sonucu döner.

```env
KOSAR_ALLOW_LIVE_WRITES=false        # ana sigorta
KOSAR_ALLOW_PAYMENT_LIVE=false       # PayTR / Nkolay
KOSAR_ALLOW_MARKETPLACE_LIVE=false   # Trendyol, Hepsiburada, Pazarama, N11
KOSAR_ALLOW_COMMON_PANEL_LIVE=false  # panel.kosarvantilator.com
KOSAR_ALLOW_NOTIFICATIONS_LIVE=false # Telegram / e-posta
```

Bir kanalın açılması için **ana sigorta ile kanal bayrağının ikisi birden** `true`
olmalıdır. Bu bayraklar yalnızca açık onayla değiştirilir.

## Kurulum

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Veritabanını ve kısıtlı kullanıcıyı oluşturun (kaynak veritabanlarına yalnızca
okuma yetkisi verildiğine dikkat edin):

```sql
CREATE DATABASE kosargrup_panel      CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE kosargrup_panel_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER 'kosarpanel'@'localhost' IDENTIFIED BY '<parola>';
GRANT ALL PRIVILEGES ON `kosargrup_panel`.*      TO 'kosarpanel'@'localhost';
GRANT ALL PRIVILEGES ON `kosargrup_panel_test`.* TO 'kosarpanel'@'localhost';
GRANT SELECT           ON `admin_grup`.*         TO 'kosarpanel'@'localhost';
GRANT SELECT           ON `admin_ticaret`.*      TO 'kosarpanel'@'localhost';
FLUSH PRIVILEGES;
```

Şemayı kurun ve ilk kullanıcıyı oluşturun:

```bash
php artisan migrate
php artisan kosar:sync-permissions
php artisan kosar:create-admin
npm run build
```

Ortamı doğrulayın:

```bash
php artisan kosar:doctor
```

## Komutlar

| Komut | Açıklama |
| --- | --- |
| `php artisan kosar:doctor` | Ortam, izolasyon ve sigorta doğrulaması (`--json` destekler) |
| `php artisan kosar:sync-permissions` | Yetki kataloğunu ve sistem rollerini veritabanına işler |
| `php artisan kosar:create-admin` | Panel kullanıcısı oluşturur |
| `php artisan test` | Test paketi |
| `./vendor/bin/pint` | Kod stili |

## Yönetim paneli

`/yonetim` adresinde sunulur. Bu önek mağaza URL kalıplarıyla (`/urun`,
`/urun-kategori`, `/urun-etiket`, `/sepet`, `/odeme`, `/hesabim`) çakışmaz.

Kayıt ekranı yoktur; hesaplar `kosar:create-admin` ile veya panelden açılır.

### Roller

| Rol | Kapsam |
| --- | --- |
| `super-admin` | Tüm yetkiler, yetki kontrolünden muaf |
| `yonetici` | Sistem ayarları dışındaki tüm modüller |
| `satis` | Sipariş, müşteri, kargo, fatura, teklif |
| `icerik` | Sayfa, blog, medya, menü, SEO |
| `depo` | Stok ve sipariş görüntüleme |

## Git hijyeni

`.gitignore` şunları kesinlikle dışarıda tutar:

- `.env` ve türevleri
- `*.sql` / `*.sql.gz` — canlı yedekler PII ve canlı ödeme anahtarları içerir
- `public/wp-content/uploads/` — eski medya (~300 MB), aynı URL'lerden sunulur
- `storage/app/legacy/`, `storage/app/imports/`, SEO baseline çıktıları
