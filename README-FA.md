# راه‌اندازی روی XAMPP (ویندوز)

نیاز: XAMPP با **PHP 8.2 یا بالاتر**. دیتابیس SQLite است و نیازی به MySQL یا phpMyAdmin نیست. همه‌چیز (vendor، دیتابیس، تنظیمات) آماده است.

## راه ۱ (ساده‌ترین): بدون Apache
1. پوشه‌ی `rayan-catalog` را از zip بیرون بیاورید (هرجا؛ بهتر است مسیرش حروف فارسی نداشته باشد).
2. روی `start.bat` دابل‌کلیک کنید. اگر XAMPP در `C:\xampp` نیست، مسیر را داخل فایل عوض کنید.
3. مرورگر باز می‌شود: http://localhost:8000

## راه ۲: با Apache
1. پوشه را داخل `C:\xampp\htdocs` بگذارید و Apache را Start کنید.
2. بروید به http://localhost/rayan-catalog/

## ورود به پنل
آدرس `/login` ← ایمیل `admin@example.com` و رمز `admin12345`
**بلافاصله از تنظیمات ← تغییر رمز، رمز را عوض کنید.**

## اگر خطا دیدید
- در `C:\xampp\php\php.ini` این خطوط نباید با `;` شروع شوند: `extension=gd` ، `extension=pdo_sqlite` ، `extension=mbstring` (بعد Apache را ری‌استارت کنید).
- جزئیات خطا: `storage/logs/laravel.log` یا `APP_DEBUG=true` در فایل `.env`.

## انتقال به هاست
`.env` را تنظیم کنید (`APP_ENV=production`، `APP_DEBUG=false`، اطلاعات MySQL) و `php artisan migrate --force` را اجرا کنید.
