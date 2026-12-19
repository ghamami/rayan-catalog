@extends('layouts.admin')
@section('title', 'فاکتورها')
@php use App\Support\Fa; @endphp
@section('content')
<form method="get" class="mb-3 flex flex-wrap gap-2">
    <input type="search" name="q" value="{{ request('q') }}" class="input flex-1 basis-40" placeholder="نام مشتری، تلفن یا شماره فاکتور" aria-label="جست‌وجو">
    <select name="state" class="input w-36!" aria-label="وضعیت"><option value="">همه</option>@foreach (['open' => 'تسویه‌نشده', 'pending' => 'در انتظار وصول', 'paid' => 'تسویه‌شده'] as $k => $l)<option value="{{ $k }}" @selected(request('state') === $k)>{{ $l }}</option>@endforeach</select>
    <button class="btn-soft">جست‌وجو</button>
    <a href="{{ route('admin.invoices.create') }}" class="btn-primary"><x-icon name="plus"/>فاکتور جدید</a>
</form>
<div class="space-y-2">
    @forelse ($invoices as $i)
        <a href="{{ route('admin.invoices.show', $i) }}" class="card flex items-center gap-3 hover:border-brand-500">
            <div class="min-w-0 flex-1">
                <p class="line-clamp-2 font-bold break-words">{{ $i->customer_name }}</p>
                <p class="muted">#{{ Fa::digits($i->id) }} · {{ Fa::date($i->invoice_date) }}</p>
            </div>
            <div class="shrink-0 text-left">
                <p class="font-black">{{ Fa::money($i->total_amount) }}</p>
                <span class="badge-{{ $i->state() }}">{{ $i::STATES[$i->state()] }}</span>
            </div>
        </a>
    @empty <p class="muted py-12 text-center">فاکتوری پیدا نشد.</p> @endforelse
</div>
<div class="mt-4 flex justify-between">
    <span>@if ($invoices->previousPageUrl())<a class="btn-soft" href="{{ $invoices->previousPageUrl() }}">صفحه‌ی قبل</a>@endif</span>
    <span>@if ($invoices->nextPageUrl())<a class="btn-soft" href="{{ $invoices->nextPageUrl() }}">صفحه‌ی بعد</a>@endif</span>
</div>
@endsection
