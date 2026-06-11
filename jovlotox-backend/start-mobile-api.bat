@echo off
cd /d "%~dp0"
echo Starting jovlotoX API on http://192.168.43.55:8000
php artisan serve --host=0.0.0.0 --port=8000
