@echo off
cd /d "%~dp0"
echo BF Pet saha siparis ekrani
echo.
echo Bu bilgisayarda: http://127.0.0.1:8001/saha
echo Ayni Wi-Fi agindaki telefonlarda: http://BILGISAYAR-IP:8001/saha
echo Bu bilgisayarin IP adresi:
ipconfig | findstr /i "IPv4"
echo.
echo Windows guvenlik duvari sorarsa yalnizca "Ozel aglar" icin izin verin.
echo Kapatmak icin bu pencereyi kapatin.
php artisan serve --host=0.0.0.0 --port=8001
