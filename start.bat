@echo off
chcp 65001 >nul
set PATH=C:\xampp\php;%PATH%
cd /d "%~dp0public"
echo Catalog: http://localhost:8000   Admin: http://localhost:8000/login
echo Close this window to stop.
start "" http://localhost:8000
php -S localhost:8000 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
