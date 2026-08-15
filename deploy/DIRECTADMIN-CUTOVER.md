# DirectAdmin cutover — kosargrup.com

Mevcut WP GitHub deploy altyapınızdan çıkarılan gerçek yollar:

| Kalem | Değer |
|--------|--------|
| Canlı document root | `/home/admin/domains/kosargrup.com/public_html` |
| WP git repo (sunucu) | `/home/admin/repos/kosargrup-site` |
| GitHub (WP) | `https://github.com/kosarteknikservis-pixel/kosargrup-site.git` |
| Deploy | `.github/workflows/deploy-live.yml` → SSH → `tools/server-deploy.sh` |
| Laravel proje (yerel) | `C:\xampp\htdocs\kosargruppanelli` |
| Laravel GitHub | `https://github.com/kosarteknikservis-pixel/kosargrup-laravel` (**private**, `main` push edildi) |

---

## Önerilen sunucu düzeni (DirectAdmin)

WordPress’i silmeyin; yanına taşıyın:

```text
/home/admin/domains/kosargrup.com/
  public_html_wp_backup/     ← eski WP (bugünkü public_html)
  public_html/               ← Laravel public/ içeriği VEYA symlink
/home/admin/repos/
  kosargrup-site/            ← WP (yedek / gerekirse rollback)
  kosargrup-laravel/         ← yeni Laravel repo (tam uygulama)
```

**Tercih edilen:** document root = Laravel `public/`:

```bash
# DirectAdmin → Domain Setup → Document Root
# /home/admin/repos/kosargrup-laravel/public
#
# VEYA public_html'i symlink yapın:
# rm -rf public_html   # önce WP'yi public_html_wp_backup yaptıktan sonra
# ln -s /home/admin/repos/kosargrup-laravel/public public_html
```

`wp-content/uploads` Laravel’de `public/wp-content/uploads` olarak kalmalı (import/sync zaten bu yolu kullanıyor).

---

## A) Yerel — Laravel’i GitHub’a alın (bir kez)

WP reposuna Laravel koymayın; **ayrı private repo** açın (öneri: `kosargrup-laravel`).

```powershell
cd C:\xampp\htdocs\kosargruppanelli
git add .
git status
# .env ASLA eklenmez (.gitignore'da olmalı)
git commit -m "Initial Laravel storefront + admin for kosargrup.com"
git branch -M main
git remote add origin https://github.com/kosarteknikservis-pixel/kosargrup-laravel.git
git push -u origin main
```

GitHub’da yeni repo yoksa önce oluşturun (private). Deploy secrets aynı SSH anahtarlarıyla eklenebilir.

---

## B) Sunucu — ilk kurulum (SSH)

```bash
# 1) WP yedek klasör
cd /home/admin/domains/kosargrup.com
cp -a public_html public_html_wp_backup_$(date +%Y%m%d)

# 2) Laravel repo
mkdir -p /home/admin/repos
cd /home/admin/repos
git clone git@github.com:kosarteknikservis-pixel/kosargrup-laravel.git kosargrup-laravel
# HTTPS kullanıyorsanız: https://github.com/kosarteknikservis-pixel/kosargrup-laravel.git

cd kosargrup-laravel
composer install --no-dev --optimize-autoloader

# 3) .env (scp ile yükleyin veya nano)
cp .env.production.example .env
nano .env   # DB, APP_KEY, PayTR, mail...

php artisan key:generate
php artisan migrate --force
php artisan kosar:sync-permissions
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache

# 4) Uploads: WP'den kopyala (bir kez)
mkdir -p public/wp-content
rsync -a /home/admin/domains/kosargrup.com/public_html_wp_backup_*/wp-content/uploads/ \
  public/wp-content/uploads/

# 5) İzinler (DirectAdmin user)
# chown -R admin:admin .
chmod -R ug+rwx storage bootstrap/cache
```

Cron (DirectAdmin → Cron Jobs):

```cron
* * * * * php /home/admin/repos/kosargrup-laravel/artisan schedule:run >> /dev/null 2>&1
```

Queue (Supervisor veya screen/tmux; yoksa cron ile):

```cron
* * * * * php /home/admin/repos/kosargrup-laravel/artisan queue:work --stop-when-empty --max-time=50 >> /dev/null 2>&1
```

---

## C) Staging smoke (DNS hâlâ WP’deyken)

Hosts veya geçici subdomain (`laravel.kosargrup.com` → aynı public):

1. Anasayfa / kategori / ürün / sepet
2. `/yonetim/giris` panel login
3. PayTR **test** ödeme
4. Görseller: `/wp-content/uploads/...`

---

## D) DNS / document root flip

1. Kısa bakım (DirectAdmin → Site redirection veya `php artisan down` hazır)
2. Son WP delta import **yerelde** → DB dump → production DB’ye aktar  
   VEYA sunucuda salt-okunur WP DB ile `php artisan kosar:import-wordpress`
3. Document Root’u Laravel `public` yap
4. `php artisan up`
5. Smoke (CUTOVER-KOSARGRUP.md §6)
6. Bayraklar: önce `KOSAR_ALLOW_NOTIFICATIONS_LIVE`, sonra `PAYMENT`, sonra `COMMON_PANEL`

---

## E) Rollback (&lt; 5 dk)

```bash
cd /home/admin/domains/kosargrup.com
# Document root'u tekrar public_html_wp_backup_YYYYMMDD yap
# veya:
rm -f public_html
ln -s public_html_wp_backup_YYYYMMDD public_html
```

WP GitHub Actions deploy’u flip sonrası **durdurun** (eski siteyi yeniden yazmasın):  
repo `kosargrup-site` → Actions → workflow disable.

---

## F) Laravel için GitHub Actions (opsiyonel)

Dosya: `kosargruppanelli/.github/workflows/deploy-live.yml`  
Aynı secrets: `SSH_HOST`, `SSH_USER`, `SSH_PORT`, `SSH_PRIVATE_KEY`

Sunucuda:

```bash
cd /home/admin/repos/kosargrup-laravel
git fetch origin main && git reset --hard origin/main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart
```

---

## Sizden netleştirmem gereken 2 nokta

1. Yeni GitHub repo adı ne olacak? (`kosargrup-laravel` uygun mu?)
2. DirectAdmin’de Document Root’u panelden değiştirebiliyor musunuz, yoksa yalnızca `public_html` mi kullanılabiliyor?

Bunlar netleşince: ilk commit/remote komutlarını sizin onayınızla çalıştırır, Actions workflow dosyasını eklerim.
