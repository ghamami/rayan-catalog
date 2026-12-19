#!/bin/sh
cd "$(dirname "$0")/public"
echo http://localhost:8000
php -S localhost:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
