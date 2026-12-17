@echo off
cd /d "%~dp0"
echo BF Pet B2B lokal sunucu: http://127.0.0.1:8000/toptan/
start "" http://127.0.0.1:8000/toptan/
php artisan serve --host=127.0.0.1 --port=8000
