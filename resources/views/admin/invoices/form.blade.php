@extends('layouts.admin')
@section('title', $invoice->exists ? 'ویرایش فاکتور '.\App\Support\Fa::digits($invoice->id) : 'فاکتور جدید')
@php
    use App\Support\Fa;
    $items = old('items', $invoice->exists ? $invoice->items->map->only(['product_id', 'description', 'quantity', 'unit_price', 'custom_fields'])->all() : []);
    $name = old('customer_name', $invoice->exists ? $invoice->customer_name : $customer?->name);
    $json = ['products' => $products, 'customers' => $customers, 'items' => array_values($items)];
@endphp
@section('content')
<form id="invoice-form" method="post" action="{{ $invoice->exists ? route('admin.invoices.update', $invoice) : route('admin.invoices.store') }}" class="space-y-4" autocomplete="off">
    @csrf
    @if ($invoice->exists) @method('put') @endif
    <section class="card grid gap-3 sm:grid-cols-2">
        <label class="block"><span class="label">مشتری *</span>
            <input class="input" name="customer_name" list="customers" value="{{ $name }}" required placeholder="نام را تایپ یا انتخاب کنید">
            <input type="hidden" name="customer_id" value="{{ old('customer_id', $customer?->id) }}">
            <datalist id="customers">@foreach ($customers as $c)<option value="{{ $c->phone ? $c->name.' — '.$c->phone : $c->name }}">@endforeach</datalist>
        </label>
        <label class="block"><span class="label">تاریخ فاکتور *</span><input class="input" name="invoice_date" data-jdp required dir="ltr" value="{{ old('invoice_date', Fa::jalali($invoice->invoice_date)) }}"></label>
        <label data-new-customer @unless(! $customer && $name) hidden @endunless class="block"><span class="label">تلفن مشتری جدید (اختیاری)</span><input class="input" name="customer_phone" inputmode="tel" value="{{ old('customer_phone') }}"></label>
    </section>

    <section class="card">
        <h2 class="mb-3 font-black">اقلام</h2>
        <div data-rows class="space-y-3"></div>
        <button type="button" data-add-row class="btn-soft mt-3 w-full"><x-icon name="plus"/>ردیف جدید</button>
    </section>

    <section class="card space-y-3">
        <div class="grid grid-cols-2 gap-3">
            <label class="block"><span class="label">تخفیف (تومان)</span><input class="input" name="discount" data-money inputmode="numeric" value="{{ old('discount', (int) $invoice->discount) }}"></label>
            <label class="block"><span class="label">مالیات (٪)</span><input class="input" name="vat_percent" inputmode="decimal" value="{{ old('vat_percent', $invoice->vat_percent + 0) }}"></label>
        </div>
        <label class="block"><span class="label">توضیح فاکتور</span><textarea class="input" name="note" rows="2">{{ old('note', $invoice->note) }}</textarea></label>
        <dl class="space-y-1 text-sm">
            <div class="flex justify-between"><dt>جمع اقلام</dt><dd data-subtotal></dd></div>
            <div class="flex justify-between"><dt>مالیات</dt><dd data-vat></dd></div>
            <div class="flex justify-between text-xl font-black text-brand-600"><dt>قابل پرداخت (تومان)</dt><dd data-total></dd></div>
        </dl>
        <button class="btn-primary w-full">{{ $invoice->exists ? 'ذخیره‌ی تغییرات' : 'ثبت فاکتور' }}</button>
    </section>
</form>

<template id="row-template">
    <div data-row class="rounded-xl border border-slate-200 p-3 dark:border-slate-700">
        <div class="flex items-start gap-2">
            <b data-number class="pt-2.5 text-sm text-slate-400"></b>
            <div class="relative min-w-0 flex-1">
                <input class="input" data-desc name="items[__i__][description]" placeholder="جست‌وجوی کالا یا تایپ شرح دلخواه" aria-label="کالا">
                <div data-suggest hidden class="absolute inset-x-0 top-full z-20 mt-1 max-h-60 overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900"></div>
                <input type="hidden" data-product-id name="items[__i__][product_id]">
            </div>
            <button type="button" data-remove-row class="icon-btn hover:text-rose-600!" aria-label="حذف ردیف"><x-icon name="trash"/></button>
        </div>
        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
            <label><span class="label">تعداد <small data-unit></small></span><input class="input" data-qty name="items[__i__][quantity]" inputmode="numeric"></label>
            <label><span class="label">قیمت واحد</span><input class="input" data-price data-money name="items[__i__][unit_price]" inputmode="numeric"></label>
            @foreach ($columns as $column)
                <label><span class="label">{{ $column['name'] }}</span><input class="input" data-custom="{{ $column['name'] }}" name="items[__i__][custom_fields][{{ $column['name'] }}]" inputmode="{{ $column['type'] === 'number' ? 'decimal' : 'text' }}"></label>
            @endforeach
            <p class="col-span-full text-left text-sm">جمع ردیف: <b data-line></b></p>
        </div>
    </div>
</template>
<script type="application/json" id="invoice-data">{!! json_encode($json, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
