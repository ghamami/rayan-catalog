@extends('layouts.admin')
@section('title', 'تنظیمات')
@php use App\Support\Fa; $columns = old('columns', $settings['custom_columns']); @endphp
@section('content')
<div class="max-w-2xl space-y-4">
    <form method="post" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="card space-y-4">
        @csrf
        <h2 class="font-black">فروشگاه</h2>
        <div data-image-box>
            <span class="label">لوگو</span>
            <img data-image-preview src="{{ $settings['logo_url'] }}" alt="" @unless($settings['logo_url']) hidden @endunless class="mb-2 h-24 rounded-xl object-contain">
            <label class="btn-soft"><x-icon name="image"/>انتخاب لوگو<input type="file" name="logo" accept="image/*,.heic,.heif" data-image-input class="sr-only"></label>
            <span data-image-note class="muted" aria-live="polite"></span>
            @if ($settings['logo_url'])<label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_logo" value="1" data-image-remove class="size-4 accent-rose-600"> حذف لوگو</label>@endif
        </div>
        <label class="block"><span class="label">نام فروشگاه *</span><input class="input" name="company_name" required value="{{ old('company_name', $settings['company_name']) }}"></label>
        <label class="block"><span class="label">نشانی و اطلاعات تماس (روی فاکتور و صفحه‌ی معرفی)</span><textarea class="input" name="contact_info" rows="3">{{ old('contact_info', $settings['contact_info']) }}</textarea></label>
        <label class="block"><span class="label">شعار (زیر نام فروشگاه در کاتالوگ)</span><input class="input" name="slogan" maxlength="150" value="{{ old('slogan', $settings['slogan']) }}"></label>
        <label class="block"><span class="label">تلفن (دکمه‌ی تماس)</span><input class="input" name="phone" dir="ltr" value="{{ old('phone', $settings['phone']) }}"></label>

        <h2 class="font-black">دریافت سفارش</h2>
        <p class="muted">هر کدام را پر کنید، دکمه‌ی ارسال سفارش برای آن نمایش داده می‌شود. اگر همه خالی باشند، سبد سفارش پنهان است.</p>
        <div class="grid gap-3 sm:grid-cols-3">
            <label class="block"><span class="label">شماره‌ی واتساپ</span><input class="input" name="whatsapp" dir="ltr" value="{{ old('whatsapp', $settings['whatsapp']) }}" placeholder="0912…"></label>
            <label class="block"><span class="label">آیدی بله</span><input class="input" name="bale" dir="ltr" value="{{ old('bale', $settings['bale']) }}" placeholder="@shop_id"></label>
            <label class="block"><span class="label">آیدی روبیکا</span><input class="input" name="rubika" dir="ltr" value="{{ old('rubika', $settings['rubika']) }}" placeholder="@shop_id"></label>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="show_prices" value="1" class="size-4 accent-brand-600" @checked($settings['show_prices'] === '1')> نمایش قیمت‌ها در کاتالوگ عمومی</label>

        <h2 class="font-black">صفحه‌ی معرفی</h2>
        <p class="muted">نشانی صفحه: <a href="{{ route('info') }}" target="_blank" class="font-bold break-all text-brand-600" dir="ltr">{{ route('info') }}</a></p>
        <label class="block"><span class="label">عنوان بزرگ</span><input class="input" name="info_title" maxlength="150" value="{{ old('info_title', $settings['info_title']) }}"></label>
        <label class="block"><span class="label">متن معرفی</span><textarea class="input" name="info_text" rows="5">{{ old('info_text', $settings['info_text']) }}</textarea></label>
        <label class="block"><span class="label">ویژگی‌ها (هر خط یک مورد)</span><textarea class="input" name="info_features" rows="4" placeholder="ارسال به سراسر کشور&#10;قیمت عمده">{{ old('info_features', $settings['info_features']) }}</textarea></label>
        <label class="block"><span class="label">متن دکمه‌ی محصولات</span><input class="input" name="info_button" maxlength="40" value="{{ old('info_button', $settings['info_button']) }}"></label>
        <div data-image-box>
            <span class="label">عکس بالای صفحه (اختیاری)</span>
            <img data-image-preview src="{{ $settings['cover_url'] }}" alt="" @unless($settings['cover_url']) hidden @endunless class="mb-2 max-h-40 rounded-xl object-contain">
            <label class="btn-soft"><x-icon name="image"/>انتخاب عکس<input type="file" name="cover" accept="image/*,.heic,.heif" data-image-input class="sr-only"></label>
            <span data-image-note class="muted" aria-live="polite"></span>
            @if ($settings['cover_url'])<label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_cover" value="1" data-image-remove class="size-4 accent-rose-600"> حذف عکس</label>@endif
        </div>

        <h2 class="font-black">ستون‌های دلخواه فاکتور</h2>
        <div data-columns class="space-y-2">
            @foreach ($columns as $i => $column)
                <div data-column class="flex gap-2">
                    <input class="input flex-1" name="columns[{{ $i }}][name]" value="{{ $column['name'] }}" aria-label="نام ستون">
                    <select class="input w-24!" name="columns[{{ $i }}][type]" aria-label="نوع"><option value="text">متن</option><option value="number" @selected(($column['type'] ?? '') === 'number')>عدد</option></select>
                    <button type="button" data-remove-column class="icon-btn" aria-label="حذف"><x-icon name="trash"/></button>
                </div>
            @endforeach
        </div>
        <button type="button" data-add-column class="btn-soft"><x-icon name="plus"/>ستون جدید</button>
        <button class="btn-primary w-full">ذخیره‌ی تنظیمات</button>
    </form>

    @if ($legacy)
        <form method="post" action="{{ route('admin.settings.convert') }}" class="card space-y-2">
            @csrf
            <h2 class="font-black">عکس‌های قدیمی</h2>
            <p class="muted">{{ Fa::digits($legacy) }} محصول هنوز عکس نسخه‌ی قبلی را دارد. هر بار تا ۱۵ عکس تبدیل می‌شود.</p>
            <button class="btn-soft">تبدیل به WebP</button>
        </form>
    @endif

    <form method="post" action="{{ route('admin.settings.password') }}" class="card space-y-3">
        @csrf
        <h2 class="font-black">تغییر رمز عبور</h2>
        <input class="input" type="password" name="current_password" placeholder="رمز فعلی" required dir="ltr" autocomplete="current-password" aria-label="رمز فعلی">
        <input class="input" type="password" name="password" placeholder="رمز جدید" required minlength="8" dir="ltr" autocomplete="new-password" aria-label="رمز جدید">
        <input class="input" type="password" name="password_confirmation" placeholder="تکرار رمز جدید" required dir="ltr" autocomplete="new-password" aria-label="تکرار رمز">
        <button class="btn-soft">تغییر رمز</button>
    </form>
</div>

<template id="column-template">
    <div data-column class="flex gap-2">
        <input class="input flex-1" name="columns[__i__][name]" placeholder="مثلاً: رنگ" aria-label="نام ستون">
        <select class="input w-24!" name="columns[__i__][type]" aria-label="نوع"><option value="text">متن</option><option value="number">عدد</option></select>
        <button type="button" data-remove-column class="icon-btn" aria-label="حذف"><x-icon name="trash"/></button>
    </div>
</template>
@endsection
