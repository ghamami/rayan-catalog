<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Setting;
use App\Support\Fa;
use App\Support\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings', ['settings' => Setting::map(), 'legacy' => $this->legacy()->count()]);
    }

    public function update(Request $request)
    {
        // آیدی را به هر شکلی که وارد شود (@name یا لینک کامل) می‌پذیرد
        foreach (['bale' => 'ble\\.ir', 'rubika' => 'rubika\\.ir'] as $field => $host) {
            $id = preg_replace('#^(https?://)?(www\.)?'.$host.'/|^@#i', '', trim((string) $request->input($field)));
            $request->merge([$field => rtrim($id, '/')]);
        }

        $data = $request->validate([
            'bale' => ['nullable', 'regex:/^[A-Za-z0-9_.]{3,40}$/'],
            'rubika' => ['nullable', 'regex:/^[A-Za-z0-9_.]{3,40}$/'],
            'slogan' => 'nullable|string|max:150',
            'info_title' => 'nullable|string|max:150',
            'info_text' => 'nullable|string|max:5000',
            'info_features' => 'nullable|string|max:2000',
            'info_button' => 'nullable|string|max:40',
            'cover' => 'nullable|file|max:15360',
            'company_name' => 'required|string|max:255',
            'contact_info' => 'nullable|string|max:1000',
            'phone' => 'nullable|string|max:30',
            'whatsapp' => 'nullable|string|max:30',
            'columns' => 'nullable|array|max:8',
            'columns.*.name' => 'nullable|string|max:40',
            'columns.*.type' => 'nullable|in:text,number',
            'logo' => 'nullable|file|max:8192',
        ], [], ['company_name' => 'نام فروشگاه', 'logo' => 'لوگو', 'cover' => 'عکس صفحه‌ی معرفی',
            'bale' => 'آیدی بله', 'rubika' => 'آیدی روبیکا', 'slogan' => 'شعار']);

        $oldLogo = Setting::map()['logo_path'];
        if ($file = $request->file('logo')) {
            [$path] = ImageStore::put($file->getRealPath(), 'logos', false, 'logo');
            Setting::put('logo_path', $path);
            ImageStore::delete($oldLogo);
        } elseif ($request->boolean('remove_logo')) {
            Setting::put('logo_path', null);
            ImageStore::delete($oldLogo);
        }

        $oldCover = Setting::map()['cover_path'];
        if ($file = $request->file('cover')) {
            [$path] = ImageStore::put($file->getRealPath(), 'covers', false, 'cover');
            Setting::put('cover_path', $path);
            ImageStore::delete($oldCover);
        } elseif ($request->boolean('remove_cover')) {
            Setting::put('cover_path', null);
            ImageStore::delete($oldCover);
        }

        foreach (['company_name', 'contact_info', 'phone', 'bale', 'rubika', 'slogan', 'info_title', 'info_text', 'info_features', 'info_button'] as $key) {
            Setting::put($key, $data[$key] ?? '');
        }
        // شماره‌ی واتساپ به شکل بین‌المللی: 98912…
        $wa = preg_replace('/\D/', '', Fa::latin($data['whatsapp'] ?? ''));
        $wa = preg_replace(['/^00/', '/^0/'], ['', '98'], $wa);
        Setting::put('whatsapp', $wa);
        Setting::put('show_prices', $request->boolean('show_prices') ? '1' : '0');

        $columns = collect($data['columns'] ?? [])
            ->filter(fn ($c) => trim($c['name'] ?? '') !== '')
            ->map(fn ($c) => ['name' => trim($c['name']), 'type' => $c['type'] ?? 'text'])
            ->unique('name')->values();
        Setting::put('custom_columns', $columns->toJson(JSON_UNESCAPED_UNICODE));

        return back()->with('ok', 'تنظیمات ذخیره شد.');
    }

    private function legacy()
    {
        return Product::whereNotNull('image_path')->whereNull('thumb_path');
    }

    /** عکس‌های نسخه‌ی قبلی را به WebP تبدیل می‌کند (هر بار چند تا، برای هاست اشتراکی) */
    public function convertImages()
    {
        $done = 0;
        $failed = [];
        foreach ($this->legacy()->get() as $product) {
            if ($done >= 15) {
                break;
            }
            $file = ImageStore::locate($product->image_path);
            if (! $file) {
                $failed[] = $product->name;

                continue;
            }
            try {
                $old = $product->image_path;
                [$main, $thumb] = ImageStore::put($file, 'products');
                $product->update(['image_path' => $main, 'thumb_path' => $thumb]);
                ImageStore::delete($old);
                $done++;
            } catch (ValidationException) {
                $failed[] = $product->name;
            }
        }
        $message = Fa::digits($done).' عکس تبدیل شد.';
        if ($failed) {
            $message .= ' فایل این محصولات پیدا نشد یا خراب است (دوباره آپلود کنید): '.implode('، ', array_slice($failed, 0, 10));
        }

        return back()->with('ok', $message);
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ], [], ['password' => 'رمز جدید', 'current_password' => 'رمز فعلی']);
        $request->user()->update(['password' => $data['password']]);

        return back()->with('ok', 'رمز عبور تغییر کرد.');
    }
}
