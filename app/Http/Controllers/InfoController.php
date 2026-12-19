<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;

/** صفحه‌ی معرفی که ویزیتور برای مشتری می‌فرستد */
class InfoController extends Controller
{
    public function __invoke()
    {
        return view('info', [
            'settings' => Setting::map(),
            'products' => Product::where('is_active', true)->whereNotNull('image_path')->orderBy('sort_order')->orderBy('id')->take(4)->get(),
        ]);
    }
}
