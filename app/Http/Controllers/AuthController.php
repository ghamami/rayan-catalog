<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function form()
    {
        return Auth::check() ? redirect()->route('admin.dashboard') : view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = 'login:'.strtolower($data['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'تلاش‌های زیاد. چند دقیقه دیگر امتحان کنید.']);
        }
        if (! Auth::attempt($data, $request->boolean('remember'))) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['email' => 'ایمیل یا رمز عبور اشتباه است.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function setupForm()
    {
        $this->guardSetup();

        return view('auth.setup');
    }

    /** ارتقای دیتابیس و ساخت مدیر، برای هاست‌هایی که ترمینال ندارند */
    public function setup(Request $request)
    {
        $this->guardSetup();
        $data = $request->validate([
            'key' => 'required|string',
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:190',
            'password' => 'required|string|min:8|confirmed',
        ]);
        if (! hash_equals((string) config('app.setup_key'), $data['key'])) {
            throw ValidationException::withMessages(['key' => 'کلید راه‌اندازی اشتباه است.']);
        }

        Artisan::call('migrate', ['--force' => true]);
        User::updateOrCreate(['email' => $data['email']], ['name' => $data['name'], 'password' => $data['password']]);

        return redirect()->route('login')->with('ok', 'راه‌اندازی انجام شد. حالا SETUP_KEY را از فایل .env حذف کنید و وارد شوید.');
    }

    private function guardSetup(): void
    {
        abort_if(strlen((string) config('app.setup_key')) < 16, 404);
    }
}
