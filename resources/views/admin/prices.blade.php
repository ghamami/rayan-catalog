@extends('layouts.admin')
@section('title', 'تغییر گروهی قیمت')
@php use App\Support\Fa; $v = fn ($k, $d = null) => $rule[$k] ?? old($k, $d); @endphp
@section('content')
<x-product-tabs/>
<form method="get" action="{{ route('admin.prices.index') }}" class="card grid grid-cols-2 gap-3 md:grid-cols-5">
    <label class="col-span-2 md:col-span-1"><span class="label">کدام محصولات</span><select class="input" name="category"><option value="all">همه</option><option value="none" @selected($v('category') === 'none')>بدون دسته</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected($v('category') == $c->id)>{{ $c->name }}</option>@endforeach</select></label>
    <label><span class="label">کار</span><select class="input" name="direction"><option value="up">افزایش</option><option value="down" @selected($v('direction') === 'down')>کاهش</option></select></label>
    <label><span class="label">نوع</span><select class="input" name="type"><option value="percent">درصد</option><option value="amount" @selected($v('type') === 'amount')>مبلغ (تومان)</option></select></label>
    <label><span class="label">مقدار</span><input class="input" name="value" inputmode="decimal" required value="{{ $v('value') }}"></label>
    <label><span class="label">گرد کردن به</span><select class="input" name="round">@foreach ([1, 100, 500, 1000, 5000, 10000] as $r)<option value="{{ $r }}" @selected($v('round', 1000) == $r)>{{ $r === 1 ? 'بدون گرد کردن' : Fa::money($r) }}</option>@endforeach</select></label>
    <button class="btn-soft col-span-2 md:col-span-5">پیش‌نمایش</button>
</form>

@if ($preview !== null)
    <section class="card mt-4">
        <h2 class="mb-2 font-black">پیش‌نمایش ({{ Fa::digits($preview->count()) }} محصول)</h2>
        @if ($preview->isEmpty())
            <p class="muted">هیچ قیمتی تغییر نمی‌کند. مقدار یا گرد کردن را بررسی کنید.</p>
        @else
            <div class="max-h-96 overflow-auto">
                <table class="table"><thead><tr><th>محصول</th><th>قیمت فعلی</th><th>قیمت جدید</th></tr></thead>
                    <tbody>@foreach ($preview as $row)<tr class="border-t border-slate-100 dark:border-slate-800"><td class="break-words">{{ $row['name'] }}</td><td>{{ Fa::money($row['old']) }}</td><td class="font-black text-brand-600">{{ Fa::money($row['new']) }}</td></tr>@endforeach</tbody>
                </table>
            </div>
            <form method="post" action="{{ route('admin.prices.apply') }}" data-confirm="قیمت‌ها تغییر کنند؟" class="mt-3">
                @csrf
                @foreach ($rule as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
                <button class="btn-primary w-full">اعمال قیمت‌های جدید</button>
            </form>
        @endif
    </section>
@endif

@if ($batches->isNotEmpty())
    <section class="card mt-4">
        <h2 class="mb-2 font-black">تغییرات اخیر</h2>
        @foreach ($batches as $batch)
            <div class="flex items-center justify-between gap-2 border-t border-slate-100 py-2 text-sm dark:border-slate-800">
                <span class="min-w-0 break-words">{{ Fa::date($batch->created_at) }} — {{ $batch->description }} ({{ Fa::digits(count($batch->changes)) }} کالا)</span>
                @if ($batch->undone_at)<span class="muted shrink-0">برگشت داده شد</span>
                @else <form method="post" action="{{ route('admin.prices.undo', $batch) }}" data-confirm="قیمت‌های قبلی برگردند؟">@csrf<button class="btn-danger">برگشت</button></form>@endif
            </div>
        @endforeach
    </section>
@endif
@endsection
