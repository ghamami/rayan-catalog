@extends('layouts.admin')
@section('title', 'دفتر مشتریان')
@php use App\Support\Fa; @endphp
@section('content')
<div class="card mb-3 flex justify-between"><span>جمع طلب</span><b class="text-rose-600">{{ Fa::money($receivable) }} تومان</b></div>
<form method="get" class="mb-3 flex flex-wrap gap-2">
    <input type="search" name="q" value="{{ request('q') }}" class="input flex-1 basis-40" placeholder="نام یا تلفن" aria-label="جست‌وجو">
    <select name="filter" class="input w-32!" aria-label="فیلتر"><option value="">همه</option><option value="debtor" @selected(request('filter') === 'debtor')>بدهکاران</option><option value="creditor" @selected(request('filter') === 'creditor')>بستانکاران</option></select>
    <button class="btn-soft">جست‌وجو</button>
    <a href="{{ route('admin.customers.create') }}" class="btn-primary"><x-icon name="plus"/>مشتری جدید</a>
</form>
<div class="space-y-2">
    @forelse ($customers as $c)
        <a href="{{ route('admin.customers.show', $c) }}" class="card flex items-center gap-3 hover:border-brand-500">
            <div class="min-w-0 flex-1"><p class="line-clamp-2 font-bold break-words">{{ $c->name }}</p><p class="muted truncate">{{ Fa::digits($c->phone) ?: 'بدون تلفن' }}</p></div>
            <div class="shrink-0 text-left">
                <p @class(['font-black', 'text-rose-600' => $c->balance > 0, 'text-emerald-600' => $c->balance <= 0])>{{ Fa::money(abs($c->balance)) }}</p>
                <p class="text-xs text-slate-400">{{ $c->balance > 0 ? 'بدهکار' : ($c->balance < 0 ? 'بستانکار' : 'بی‌حساب') }}</p>
            </div>
        </a>
    @empty <p class="muted py-12 text-center">مشتری‌ای پیدا نشد.</p> @endforelse
</div>
@endsection
