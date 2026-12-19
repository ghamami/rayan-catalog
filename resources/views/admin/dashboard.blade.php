@extends('layouts.admin')
@section('title', 'داشبورد')
@php use App\Support\Fa; @endphp
@section('content')
<p class="muted mb-4">امروز {{ Fa::date(now()) }}</p>
<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    @foreach ([['طلب از مشتریان', $receivable, 'text-rose-600'], ['فروش این ماه', $monthSales, 'text-brand-600'], ['دریافتی این ماه', $monthReceived, 'text-emerald-600'], ['چک‌های در انتظار', $pendingCheques, 'text-amber-600']] as [$label, $value, $color])
        <div class="card"><p class="muted">{{ $label }}</p><p class="mt-1 text-xl font-black break-words {{ $color }}">{{ Fa::money($value) }}</p><p class="text-xs text-slate-400">تومان</p></div>
    @endforeach
</div>
<div class="mt-4 grid grid-cols-3 gap-3">
    <a href="{{ route('admin.invoices.create') }}" class="btn-primary"><x-icon name="receipt"/>فاکتور جدید</a>
    <a href="{{ route('admin.products.create') }}" class="btn-soft"><x-icon name="box"/>محصول جدید</a>
    <a href="{{ route('admin.customers.create') }}" class="btn-soft"><x-icon name="users"/>مشتری جدید</a>
</div>
<div class="mt-4 grid gap-4 lg:grid-cols-2">
    <section class="card">
        <h2 class="mb-2 font-black">بیشترین بدهکاران</h2>
        @forelse ($debtors as $c)
            <a href="{{ route('admin.customers.show', $c) }}" class="flex justify-between gap-3 border-t border-slate-100 py-2 text-sm dark:border-slate-800"><span class="min-w-0 truncate">{{ $c->name }}</span><b class="shrink-0 text-rose-600">{{ Fa::money($c->balance) }}</b></a>
        @empty <p class="muted">بدهکاری وجود ندارد.</p> @endforelse
    </section>
    <section class="card">
        <h2 class="mb-2 font-black">آخرین فاکتورها</h2>
        @forelse ($invoices as $i)
            <a href="{{ route('admin.invoices.show', $i) }}" class="flex items-center justify-between gap-3 border-t border-slate-100 py-2 text-sm dark:border-slate-800"><span class="min-w-0 flex-1 truncate">#{{ Fa::digits($i->id) }} {{ $i->customer_name }}</span><span class="badge-{{ $i->state() }}">{{ $i::STATES[$i->state()] }}</span><b class="shrink-0">{{ Fa::money($i->total_amount) }}</b></a>
        @empty <p class="muted">هنوز فاکتوری ثبت نشده.</p> @endforelse
    </section>
    @if ($cheques->isNotEmpty())
        <section class="card lg:col-span-2">
            <h2 class="mb-2 font-black">چک‌های وصول‌نشده</h2>
            @foreach ($cheques as $p)
                <a href="{{ route('admin.customers.show', $p->customer) }}" class="flex justify-between gap-3 border-t border-slate-100 py-2 text-sm dark:border-slate-800"><span class="min-w-0 truncate">{{ $p->customer->name }}</span><span class="shrink-0">سررسید {{ Fa::date($p->due_on) ?: '—' }}</span><b class="shrink-0">{{ Fa::money($p->amount) }}</b></a>
            @endforeach
        </section>
    @endif
</div>
@endsection
