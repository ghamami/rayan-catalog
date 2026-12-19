@extends('layouts.base')

@section('body')
@php
    $nav = [
        ['admin.dashboard', 'admin', 'home', 'داشبورد'],
        ['admin.products.index', 'admin/products* admin/categories* admin/prices*', 'box', 'محصولات'],
        ['admin.invoices.index', 'admin/invoices*', 'receipt', 'فاکتورها'],
        ['admin.customers.index', 'admin/customers*', 'users', 'مشتریان'],
        ['admin.settings.edit', 'admin/settings*', 'cog', 'تنظیمات'],
    ];
@endphp
<div class="lg:flex">
    <aside class="no-print sticky top-0 hidden h-screen w-60 shrink-0 flex-col border-l border-slate-200 bg-white p-4 lg:flex dark:border-slate-800 dark:bg-slate-900">
        <p class="mb-6 px-3 text-lg font-black text-brand-600">پنل مدیریت</p>
        <nav class="space-y-1">
            @foreach ($nav as [$route, $match, $icon, $label])
                <a href="{{ route($route) }}" @class(['nav-link', 'nav-on' => request()->is(...explode(' ', $match))])><x-icon :name="$icon"/>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="mt-auto space-y-1">
            <a href="{{ route('catalog') }}" target="_blank" class="nav-link"><x-icon name="search"/>مشاهده‌ی کاتالوگ</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="nav-link w-full"><x-icon name="out"/>خروج</button></form>
        </div>
    </aside>

    <div class="min-w-0 flex-1">
        <header class="no-print sticky top-0 z-20 flex items-center gap-2 border-b border-slate-200 bg-white/90 px-4 py-2 backdrop-blur lg:px-8 dark:border-slate-800 dark:bg-slate-900/90">
            <h1 class="min-w-0 flex-1 truncate text-lg font-black">@yield('title')</h1>
            <a href="{{ route('catalog') }}" target="_blank" class="icon-btn lg:hidden" aria-label="کاتالوگ"><x-icon name="search"/></a>
            <button type="button" data-theme-toggle class="icon-btn" aria-label="حالت شب"><x-icon name="moon"/></button>
            <form method="post" action="{{ route('logout') }}" class="lg:hidden">@csrf<button class="icon-btn" aria-label="خروج"><x-icon name="out"/></button></form>
        </header>

        <main class="mx-auto max-w-5xl p-4 pb-28 lg:p-8">
            <x-flash/>
            @yield('content')
        </main>
    </div>
</div>

<nav class="no-print fixed inset-x-0 bottom-0 z-30 flex border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)] lg:hidden dark:border-slate-800 dark:bg-slate-900">
    @foreach ($nav as [$route, $match, $icon, $label])
        <a href="{{ route($route) }}" @class(['flex flex-1 flex-col items-center gap-1 py-2 text-xs', 'font-bold text-brand-600' => request()->is(...explode(' ', $match)), 'text-slate-500' => ! request()->is(...explode(' ', $match))])><x-icon :name="$icon"/>{{ $label }}</a>
    @endforeach
</nav>
@endsection
