@extends('layouts.admin')
@section('title', 'فاکتور '.\App\Support\Fa::digits($invoice->id))
@php
    use App\Support\Fa;
    $subtotal = $invoice->items->sum(fn ($i) => $i->quantity * $i->unit_price);
    $vat = $invoice->total_amount - ($subtotal - $invoice->discount);
@endphp
@section('content')
<div class="no-print mb-3 flex flex-wrap items-center gap-2">
    <span class="badge-{{ $invoice->state() }}">{{ $invoice::STATES[$invoice->state()] }}</span>
    <span class="flex-1"></span>
    <button type="button" data-print class="btn-primary"><x-icon name="print"/>چاپ / ذخیره‌ی PDF</button>
    <a href="{{ route('admin.invoices.edit', $invoice) }}" class="btn-soft"><x-icon name="edit"/>ویرایش</a>
    <form method="post" action="{{ route('admin.invoices.destroy', $invoice) }}" data-confirm="فاکتور حذف شود؟">@csrf @method('delete')<button class="btn-danger"><x-icon name="trash"/>حذف</button></form>
</div>

<article class="card print-plain p-6!">
    <header class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            @if ($settings['logo_url'])<img src="{{ $settings['logo_url'] }}" alt="" class="mb-2 max-h-20 max-w-40">@endif
            <h2 class="text-xl font-black break-words">{{ $settings['company_name'] }}</h2>
            <p class="text-sm whitespace-pre-line">{{ $settings['contact_info'] }}</p>
        </div>
        <div class="shrink-0 text-left">
            <p class="text-2xl font-black">فاکتور فروش</p>
            <p>شماره: {{ Fa::digits($invoice->id) }}</p>
            <p>تاریخ: {{ Fa::date($invoice->invoice_date) }}</p>
        </div>
    </header>
    <div class="my-4 rounded-xl border border-slate-300 p-3 text-sm break-words">
        <b>مشتری:</b> {{ $invoice->customer_name }}
        @if ($invoice->customer?->phone) — <b>تلفن:</b> {{ Fa::digits($invoice->customer->phone) }} @endif
        @if ($invoice->customer?->address) <br><b>نشانی:</b> {{ $invoice->customer->address }} @endif
    </div>
    <div class="overflow-x-auto">
        <table class="table border border-slate-300 [&_td]:border [&_td]:border-slate-300 [&_th]:border [&_th]:border-slate-300">
            <thead><tr><th>#</th><th>شرح</th>@foreach ($columns as $c)<th>{{ $c }}</th>@endforeach<th>تعداد</th><th>قیمت واحد</th><th>جمع</th></tr></thead>
            <tbody>
                @foreach ($invoice->items as $item)
                    <tr><td>{{ Fa::digits($loop->iteration) }}</td><td class="min-w-32 break-words">{{ $item->description }}</td>
                        @foreach ($columns as $c)<td>{{ Fa::digits($item->custom_fields[$c] ?? '') }}</td>@endforeach
                        <td>{{ Fa::digits($item->quantity) }}</td><td>{{ Fa::money($item->unit_price) }}</td><td>{{ Fa::money($item->quantity * $item->unit_price) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <dl class="mt-4 mr-auto max-w-xs space-y-1 text-sm">
        <div class="flex justify-between"><dt>جمع اقلام</dt><dd>{{ Fa::money($subtotal) }}</dd></div>
        @if ($invoice->discount > 0)<div class="flex justify-between"><dt>تخفیف</dt><dd>{{ Fa::money($invoice->discount) }}</dd></div>@endif
        @if ($invoice->vat_percent > 0)<div class="flex justify-between"><dt>مالیات ({{ Fa::digits($invoice->vat_percent + 0) }}٪)</dt><dd>{{ Fa::money($vat) }}</dd></div>@endif
        <div class="flex justify-between border-t-2 border-current pt-2 text-lg font-black"><dt>مبلغ کل (تومان)</dt><dd>{{ Fa::money($invoice->total_amount) }}</dd></div>
        <div class="flex justify-between"><dt>پرداخت‌شده</dt><dd>{{ Fa::money($invoice->paid_amount) }}</dd></div>
        <div class="flex justify-between font-bold"><dt>مانده‌ی این فاکتور</dt><dd>{{ Fa::money($invoice->remaining()) }}</dd></div>
    </dl>
    @if ($invoice->note)<p class="mt-4 text-sm whitespace-pre-line">{{ $invoice->note }}</p>@endif
</article>

@if ($invoice->customer && $invoice->remaining() > 0)
    <details class="no-print card mt-4" @if($errors->any()) open @endif>
        <summary class="font-black">ثبت دریافتی برای این فاکتور</summary>
        <div class="mt-3"><x-payment-form :customer="$invoice->customer" :invoice="$invoice" :amount="(int) $invoice->remaining()"/></div>
    </details>
@endif
@if ($invoice->customer)<a href="{{ route('admin.customers.show', $invoice->customer) }}" class="no-print btn-soft mt-3">دفتر حساب این مشتری</a>@endif
@endsection
