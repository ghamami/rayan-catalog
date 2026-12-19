<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->setLocale('fa');

        // آدرس عکس‌ها در هر مسیری (پوشه‌ی htdocs یا دامنه) درست ساخته شود
        config(['filesystems.disks.public.url' => rtrim(asset('uploads'), '/')]);
    }
}
