# BF Pet B2B - Windows lokal kurulum
# Kullanim (proje klasorunde PowerShell):
#   powershell -ExecutionPolicy Bypass -File .\kurulum-windows.ps1
# Gerekenler: PHP 8.3+ (pdo_sqlite, mbstring, intl, fileinfo, openssl acik), Composer, Node.js 22+

$ErrorActionPreference = 'Stop'
Set-Location -Path $PSScriptRoot

function Gerekli($komut, $ipucu) {
    if (-not (Get-Command $komut -ErrorAction SilentlyContinue)) {
        Write-Host "[$komut] bulunamadi. $ipucu" -ForegroundColor Red
        exit 1
    }
}
Gerekli 'php' 'PHP 8.3+ kurun (or. winget install PHP.PHP.8.3 veya Laragon/Herd).'
Gerekli 'composer' 'Composer kurun: https://getcomposer.org/Composer-Setup.exe'
Gerekli 'npm' 'Node.js kurun: winget install OpenJS.NodeJS.LTS'

$sqlite = php -r "echo extension_loaded('pdo_sqlite') ? 'ok' : 'yok';"
if ($sqlite -ne 'ok') {
    Write-Host "PHP'de pdo_sqlite kapali. php.ini icinde 'extension=pdo_sqlite' ve 'extension=sqlite3' satirlarinin basindaki ; isaretini kaldirin." -ForegroundColor Red
    exit 1
}

Write-Host '1/6 .env hazirlaniyor (SQLite, bayi modu acik, canli yazmalar kapali)...' -ForegroundColor Cyan
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
$env_ = Get-Content .env -Encoding UTF8
$env_ = $env_ -replace '^DB_CONNECTION=.*', 'DB_CONNECTION=sqlite' `
              -replace '^DB_DATABASE=.*', '# DB_DATABASE=' `
              -replace '^APP_URL=.*', 'APP_URL=http://127.0.0.1:8000' `
              -replace '^APP_ENV=.*', 'APP_ENV=local' `
              -replace '^B2B_DEALER_MODE=.*', 'B2B_DEALER_MODE=true' `
              -replace '^KOSAR_ALLOW_LIVE_WRITES=.*', 'KOSAR_ALLOW_LIVE_WRITES=false' `
              -replace '^MAIL_MAILER=.*', 'MAIL_MAILER=log'
Set-Content .env $env_ -Encoding UTF8
if (-not (Test-Path database\database.sqlite)) { New-Item database\database.sqlite -ItemType File | Out-Null }

Write-Host '2/6 PHP paketleri (composer install)...' -ForegroundColor Cyan
composer install --no-interaction --prefer-dist

Write-Host '3/6 Uygulama anahtari...' -ForegroundColor Cyan
$key = Select-String -Path .env -Pattern '^APP_KEY=.+' -Quiet
if (-not $key) { php artisan key:generate --force }

Write-Host '4/6 Veritabani ve ornek veriler...' -ForegroundColor Cyan
php artisan migrate --force
php artisan db:seed --force
php artisan db:seed --class=LocalDemoSeeder --force
Write-Host '    bfpet.com.tr katalogu ve resimleri (ilk kurulumda birkac dakika surer)...' -ForegroundColor Cyan
php artisan bfpet:katalog-aktar --demo-gizle
php artisan storage:link 2>$null

Write-Host '5/6 Arayuz dosyalari (npm)...' -ForegroundColor Cyan
npm install --no-audit --no-fund
npm run build

Write-Host '6/6 Tamam.' -ForegroundColor Green
Write-Host ''
Write-Host 'Baslatmak icin: baslat.bat  (veya: php artisan serve)' -ForegroundColor Green
Write-Host 'Site:          http://127.0.0.1:8000/toptan/'
Write-Host 'Saha siparis:  saha-baslat.bat -> http://127.0.0.1:8001/saha'
Write-Host 'Yonetim paneli: http://127.0.0.1:8000/yonetim/giris'
Write-Host 'Demo hesaplar ve parola: LOKAL-KURULUM.md'
