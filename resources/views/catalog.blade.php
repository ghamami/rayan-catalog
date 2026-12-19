@extends('layouts.base', ['script' => 'resources/js/catalog.js'])
@section('title', 'کاتالوگ محصولات | '.$settings['company_name'])
@php
    use App\Support\Fa;
    $prices = $settings['show_prices'] === '1';
    $messengers = \App\Models\Setting::messengers($settings);
@endphp
@section('body')
<header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
    <div class="mx-auto flex max-w-6xl items-center gap-3 p-4">
        @if ($settings['logo_url'])<img src="{{ $settings['logo_url'] }}" alt="" class="size-14 shrink-0 rounded-xl object-contain">@endif
        <div class="min-w-0 flex-1">
            <h1 class="truncate text-xl font-black">{{ $settings['company_name'] }}</h1>
            @if ($settings['slogan'])<p class="muted line-clamp-2 break-words">{{ $settings['slogan'] }}</p>@endif
        </div>
        <a href="{{ route('info') }}" class="btn-soft px-3!" aria-label="درباره‌ی ما" title="درباره‌ی ما"><x-icon name="info"/></a>
        @if ($settings['phone'])<a href="tel:{{ preg_replace('/[^\d+]/', '', Fa::latin($settings['phone'])) }}" class="btn-primary" aria-label="تماس"><x-icon name="phone"/><span class="hidden sm:inline">تماس</span></a>@endif
        <button type="button" data-theme-toggle class="icon-btn" aria-label="حالت شب"><x-icon name="moon"/></button>
    </div>
</header>

<div class="sticky top-0 z-20 border-b border-slate-200 bg-slate-50/95 backdrop-blur dark:border-slate-800 dark:bg-slate-950/95">
    <div class="mx-auto max-w-6xl space-y-2 p-3">
        <div class="flex gap-2">
            <label class="relative min-w-0 flex-1">
                <span class="sr-only">جست‌وجو</span>
                <x-icon name="search" class="pointer-events-none absolute top-3 right-3 text-slate-400"/>
                <input type="search" data-search class="input pr-10" placeholder="جست‌وجوی نام یا کد کالا…">
            </label>
            <select data-sort class="input w-32! shrink-0" aria-label="مرتب‌سازی">
                <option value="default">پیشنهادی</option>
                @if ($prices)<option value="cheap">ارزان‌ترین</option><option value="expensive">گران‌ترین</option>@endif
                <option value="name">الفبا</option>
            </select>
        </div>
        @if ($categories->isNotEmpty())
            <div class="flex gap-2 overflow-x-auto pb-1">
                <button type="button" class="chip chip-on" data-category-chip="" aria-pressed="true">همه</button>
                @foreach ($categories as $category)
                    <button type="button" class="chip" data-category-chip="{{ $category->id }}" aria-pressed="false">{{ $category->name }}</button>
                @endforeach
            </div>
        @endif
    </div>
</div>

<main class="mx-auto max-w-6xl p-3 pb-72">
    <p class="muted mb-3" data-count></p>
    <div data-grid class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
        @foreach ($products as $product)
            @php $price = $prices ? Fa::money($product->price).' تومان' : 'برای قیمت تماس بگیرید'; @endphp
            <article data-card data-id="{{ $product->id }}" data-order="{{ $loop->index }}" data-price="{{ $prices ? $product->price : 0 }}"
                     data-name="{{ $product->name }}" data-unit="{{ $product->unit }}" data-category="{{ $product->category_id }}"
                     data-search="{{ $product->searchText() }}" data-image="{{ $product->imageUrl() }}" data-price-label="{{ $price }}"
                     data-meta="{{ collect([$product->category?->name, $product->code ? 'کد '.Fa::digits($product->code) : null, 'واحد: '.$product->unit])->filter()->implode(' · ') }}"
                     data-description="{{ $product->description }}"
                     class="card flex min-w-0 flex-col overflow-hidden p-0!">
                <button type="button" class="block w-full text-right">
                    @if ($product->image_path)
                        <img src="{{ $product->thumbUrl() }}" alt="{{ $product->name }}" loading="lazy" decoding="async" class="aspect-square w-full bg-white object-cover">
                    @else
                        <span class="grid aspect-square w-full place-items-center bg-slate-100 text-slate-400 dark:bg-slate-800"><x-icon name="image" class="size-10"/></span>
                    @endif
                    <span class="block p-3 pb-1">
                        <span class="line-clamp-2 min-h-12 font-bold break-words">{{ $product->name }}</span>
                    </span>
                </button>
                <div class="mt-auto flex items-center justify-between gap-2 px-3 pb-3">
                    <span class="min-w-0 text-sm font-black break-words text-brand-600">{{ $price }}</span>
                    @if ($messengers)
                        <button type="button" data-add class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-600 text-white transition hover:bg-brand-700 active:scale-90" aria-label="افزودن {{ $product->name }} به سفارش" title="افزودن به سفارش">
                            <x-icon name="plus" class="size-4" data-plus-icon/><x-icon name="check" class="hidden size-4" data-check-icon/>
                        </button>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
    <p data-empty hidden class="muted py-16 text-center">کالایی پیدا نشد.</p>
</main>

<dialog id="product-dialog" class="m-auto max-h-[92dvh] w-[min(94vw,30rem)] overflow-y-auto rounded-2xl bg-white p-0 text-inherit dark:bg-slate-900">
    <div class="relative">
        <img data-d-image alt="" class="aspect-square w-full bg-white object-contain">
        <div data-d-noimage hidden class="grid aspect-square w-full place-items-center bg-slate-100 text-slate-400 dark:bg-slate-800"><x-icon name="image" class="size-16"/></div>
        <button type="button" data-d-close class="icon-btn absolute top-2 left-2 bg-white/90 dark:bg-slate-900/90" aria-label="بستن"><x-icon name="x"/></button>
        <button type="button" data-d-prev class="icon-btn absolute top-1/2 right-2 bg-white/90 dark:bg-slate-900/90" aria-label="قبلی"><x-icon name="right"/></button>
        <button type="button" data-d-next class="icon-btn absolute top-1/2 left-2 bg-white/90 dark:bg-slate-900/90" aria-label="بعدی"><x-icon name="left"/></button>
    </div>
    <div class="space-y-2 p-5">
        <h2 data-d-name class="text-xl font-black break-words"></h2>
        <p data-d-meta class="muted"></p>
        <p data-d-price class="text-xl font-black text-brand-600"></p>
        <p data-d-desc class="text-sm leading-7 break-words whitespace-pre-line"></p>
        @if ($messengers)<button type="button" data-d-add class="btn-primary w-full">افزودن به سفارش</button>@endif
    </div>
</dialog>

@if ($messengers)
    <aside data-cart data-prices="{{ $prices ? 1 : 0 }}" hidden class="fixed inset-x-0 bottom-0 z-30 mx-auto max-w-lg p-3">
        <details class="card shadow-xl">
            <summary class="flex items-center justify-between gap-2 font-bold"><span data-cart-count></span><span data-cart-total class="text-brand-600"></span></summary>
            <ul data-cart-items class="my-3 max-h-48 space-y-2 overflow-y-auto"></ul>
            <p class="muted mb-2">ارسال سفارش در:</p>
            <div class="flex gap-2">
                @foreach ($messengers as $m)
                    <a data-cart-send="{{ $m['prefill'] ? 'prefill' : 'copy' }}" data-url="{{ $m['url'] }}" href="{{ $m['url'] }}" target="_blank" rel="noopener" class="btn-primary min-w-0 flex-1 px-2!">{{ $m['label'] }}</a>
                @endforeach
            </div>
            <div data-copy-help hidden class="mt-3">
                <p data-copy-status class="mb-1 text-sm font-bold" role="status"></p>
                <textarea data-copy-text readonly rows="4" class="input" aria-label="متن سفارش"></textarea>
            </div>
        </details>
    </aside>
    <template id="cart-row">
        <li class="flex items-center gap-2 text-sm">
            <span data-name class="min-w-0 flex-1 break-words"></span>
            <button type="button" data-minus class="btn-soft px-3! py-1!" aria-label="کم کردن">−</button>
            <b data-qty class="w-6 text-center"></b>
            <button type="button" data-plus class="btn-soft px-3! py-1!" aria-label="زیاد کردن">+</button>
        </li>
    </template>
@endif
@endsection
