<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('admin:create {email} {name=مدیر}', function (string $email, string $name) {
    $password = $this->secret('رمز عبور (حداقل ۸ حرف)');
    if (strlen((string) $password) < 8) {
        $this->error('رمز کوتاه است.');

        return 1;
    }
    User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password]);
    $this->info('مدیر ساخته شد.');

    return 0;
})->purpose('ساخت یا تغییر رمز مدیر');
