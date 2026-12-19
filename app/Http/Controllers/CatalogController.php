<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;

class CatalogController extends Controller
{
    public function __invoke()
    {
        return view('catalog', [
            'settings' => Setting::map(),
            'products' => Product::with('category')->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(),
            'categories' => Category::whereHas('products', fn ($q) => $q->where('is_active', true))
                ->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }
}
