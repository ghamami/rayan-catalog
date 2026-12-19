@extends('layouts.base', ['script' => 'resources/js/info.js'])
@section('title', $settings['company_name'].($settings['slogan'] ? ' | '.$settings['slogan'] : ''))
@php
    use App\Support\Fa;
    $messengers = \App\Models\Setting::messengers($settings);
    $features = array_filter(array_map('trim', preg_split('/\R/u', $settings['info_features'])));
    $image = $settings['cover_url'] ?? $settings['logo_url'];
    $description = \Illuminate\Support\Str::limit($settings['info_text'] ?: $settings['slogan'], 160);
@endphp
@push('meta')
    <meta name="description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $settings['company_name'] }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ route('info') }}">
    @if ($image)<meta property="og:image" content="{{ url($image) }}">@endif
@endpush
@section('body')
<header class="mx-auto flex max-w-3xl items-center gap-3 p-4">
    @if ($settings['logo_url'])<img src="{{ $settings['logo_url'] }}" alt="" class="size-12 shrink-0 rounded-xl object-contain">@endif
    <p class="min-w-0 flex-1 truncate text-lg font-black">{{ $settings['company_name'] }}</p>
    <button type="button" data-theme-toggle class="icon-btn" aria-label="حالت شب"><x-icon name="moon"/></button>
</header>

<main class="mx-auto max-w-3xl space-y-6 p-4 pt-0 pb-12">
    <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-brand-700 to-brand-900 text-white shadow-xl">
        @if ($settings['cover_url'])<img src="{{ $settings['cover_url'] }}" alt="" class="max-h-96 w-full object-cover">@endif
        <div class="space-y-4 p-6 text-center sm:p-10">
            @if ($settings['slogan'])<p class="text-sm font-bold break-words text-brand-100">{{ $settings['slogan'] }}</p>@endif
            <h1 class="text-2xl leading-relaxed font-black break-words sm:text-3xl">{{ $settings['info_title'] ?: $settings['company_name'] }}</h1>
            @if ($settings['info_text'])<p class="leading-8 break-words whitespace-pre-line text-brand-50">{{ $settings['info_text'] }}</p>@endif
            <a href="{{ route('catalog') }}" class="btn w-full bg-white py-3.5! text-base! text-brand-900 hover:bg-brand-50 sm:w-auto sm:px-12!">{{ $settings['info_button'] ?: 'مشاهده‌ی محصولات' }}<x-icon name="left"/></a>
        </div>
    </section>

    @if ($features)
        <ul class="grid gap-3 sm:grid-cols-2">
            @foreach ($features as $feature)
                <li class="card flex items-start gap-3"><x-icon name="check" class="mt-0.5 text-brand-600"/><span class="min-w-0 break-words">{{ $feature }}</span></li>
            @endforeach
        </ul>
    @endif

    @if ($products->isNotEmpty())
        <section>
            <h2 class="mb-3 font-black">نمونه‌ای از محصولات</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($products as $p)
                    <a href="{{ route('catalog') }}" class="card min-w-0 overflow-hidden p-0!">
                        <img src="{{ $p->thumbUrl() }}" alt="{{ $p->name }}" loading="lazy" class="aspect-square w-full bg-white object-cover">
                        <span class="line-clamp-2 p-2 text-sm font-bold break-words">{{ $p->name }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="card space-y-3">
        <h2 class="font-black">ارتباط با ما</h2>
        @if ($settings['contact_info'])<p class="text-sm leading-7 break-words whitespace-pre-line">{{ $settings['contact_info'] }}</p>@endif
        <div class="flex flex-wrap gap-2">
            @if ($settings['phone'])<a href="tel:{{ preg_replace('/[^\d+]/', '', Fa::latin($settings['phone'])) }}" class="btn-primary flex-1"><x-icon name="phone"/>تماس</a>@endif
            @foreach ($messengers as $m)<a href="{{ $m['url'] }}" target="_blank" rel="noopener" class="btn-soft flex-1">{{ $m['label'] }}</a>@endforeach
        </div>
        <button type="button" data-share class="btn-soft w-full"><x-icon name="share"/><span data-share-label class="min-w-0 break-all">ارسال این صفحه برای دیگران</span></button>
    </section>
</main>
@endsection
