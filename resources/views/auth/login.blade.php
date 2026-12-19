@extends('layouts.base')
@section('title', 'ورود مدیر')
@section('body')
<main class="grid min-h-dvh place-items-center p-4">
    <form method="post" action="{{ route('login') }}" class="card w-full max-w-sm space-y-4 p-6">
        @csrf
        <h1 class="text-xl font-black">ورود مدیر</h1>
        <x-flash/>
        <label class="block"><span class="label">ایمیل</span><input class="input" type="email" name="email" value="{{ old('email') }}" required autofocus dir="ltr" autocomplete="username"></label>
        <label class="block"><span class="label">رمز عبور</span><input class="input" type="password" name="password" required dir="ltr" autocomplete="current-password"></label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="size-4 accent-brand-600"> مرا به خاطر بسپار</label>
        <button class="btn-primary w-full">ورود</button>
    </form>
</main>
@endsection
