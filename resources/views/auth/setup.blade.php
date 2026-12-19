@extends('layouts.base')
@section('title', 'راه‌اندازی')
@section('body')
<main class="grid min-h-dvh place-items-center p-4">
    <form method="post" action="{{ route('setup') }}" class="card w-full max-w-sm space-y-4 p-6">
        @csrf
        <h1 class="text-xl font-black">راه‌اندازی اولیه</h1>
        <p class="muted">دیتابیس ارتقا داده می‌شود و حساب مدیر ساخته می‌شود. قبل از ادامه از دیتابیس پشتیبان بگیرید.</p>
        <x-flash/>
        <label class="block"><span class="label">کلید راه‌اندازی (SETUP_KEY)</span><input class="input" type="password" name="key" required dir="ltr"></label>
        <label class="block"><span class="label">نام شما</span><input class="input" name="name" value="{{ old('name') }}" required></label>
        <label class="block"><span class="label">ایمیل</span><input class="input" type="email" name="email" value="{{ old('email') }}" required dir="ltr"></label>
        <label class="block"><span class="label">رمز عبور (حداقل ۸ حرف)</span><input class="input" type="password" name="password" required minlength="8" dir="ltr"></label>
        <label class="block"><span class="label">تکرار رمز عبور</span><input class="input" type="password" name="password_confirmation" required dir="ltr"></label>
        <button class="btn-primary w-full">ارتقا و ساخت مدیر</button>
    </form>
</main>
@endsection
