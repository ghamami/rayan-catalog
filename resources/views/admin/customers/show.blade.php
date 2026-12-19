@extends('layouts.admin')
@section('title', $customer->name)
@php use App\Models\Payment; use App\Support\Fa; @endphp
@section('content')
<div class="no-print mb-3 flex flex-wrap gap-2">
    <a href="{{ route('admin.invoices.create', ['customer' => $customer->id]) }}" class="btn-primary"><x-icon name="plus"/>فاکتور جدید</a>
    @if ($customer->phone)<a href="tel:{{ Fa::latin($customer->phone) }}" class="btn-soft"><x-icon name="phone"/>تماس</a>@endif
    <button type="button" data-print class="btn-soft"><x-icon name="print"/>چاپ صورت‌حساب</button>
    <a href="{{ route('admin.customers.edit', $customer) }}" class="btn-soft"><x-icon name="edit"/>ویرایش</a>
    <form method="post" action="{{ route('admin.customers.destroy', $customer) }}" data-confirm="مشتری و دریافتی‌هایش حذف شوند؟">@csrf @method('delete')<button class="btn-danger">حذف</button></form>
</div>

<div class="card print-plain mb-3">
    <h2 class="text-lg font-black break-words">{{ $customer->name }}</h2>
    <p class="muted break-words">{{ collect([Fa::digits($customer->phone), $customer->address])->filter()->implode(' — ') }}</p>
    <p class="muted break-words whitespace-pre-line">{{ $customer->note }}</p>
    <div class="mt-3 grid grid-cols-2 gap-2 text-sm sm:grid-cols-4">
        <p>جمع خرید<br><b>{{ Fa::money($bought) }}</b></p>
        <p>دریافتی وصول‌شده<br><b class="text-emerald-600">{{ Fa::money($received) }}</b></p>
        <p>چک در انتظار<br><b class="text-amber-600">{{ Fa::money($pending) }}</b></p>
        <p>مانده ({{ $balance > 0 ? 'بدهکار' : ($balance < 0 ? 'بستانکار' : 'بی‌حساب') }})<br><b class="text-lg {{ $balance > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ Fa::money(abs($balance)) }}</b></p>
    </div>
</div>

<details class="no-print card mb-3" @if($errors->any()) open @endif>
    <summary class="font-black">ثبت دریافتی</summary>
    <p class="muted my-2">مبلغ خودکار از قدیمی‌ترین بدهی کم می‌شود.</p>
    <x-payment-form :customer="$customer"/>
</details>

<section class="card print-plain">
    <h2 class="mb-2 font-black">دفتر حساب</h2>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>تاریخ</th><th>شرح</th><th>خرید</th><th>دریافت</th><th>مانده</th><th class="no-print"></th></tr></thead>
            <tbody>
                @if ($customer->opening_balance != 0)<tr class="border-t border-slate-200 dark:border-slate-800"><td></td><td>مانده‌ی اول دوره</td><td></td><td></td><td>{{ Fa::money($customer->opening_balance) }}</td><td class="no-print"></td></tr>@endif
                @forelse ($rows as $row)
                    <tr class="border-t border-slate-200 dark:border-slate-800">
                        <td class="whitespace-nowrap">{{ Fa::date($row['date']) }}</td>
                        <td>
                            @if ($row['invoice'])<a class="font-bold text-brand-600" href="{{ route('admin.invoices.show', $row['invoice']) }}">فاکتور {{ Fa::digits($row['invoice']->id) }}</a>
                            @else {{ Payment::METHODS[$row['payment']->method] ?? '' }}
                                @unless ($row['payment']->is_cleared)<span class="badge-pending">{{ Fa::money($row['payment']->amount) }} در انتظار · {{ Fa::date($row['payment']->due_on) }}</span>@endunless
                                <span class="muted block break-words">{{ $row['payment']->note }}</span>
                            @endif
                        </td>
                        <td>{{ $row['debit'] ? Fa::money($row['debit']) : '' }}</td>
                        <td class="text-emerald-600">{{ $row['credit'] ? Fa::money($row['credit']) : '' }}</td>
                        <td class="whitespace-nowrap">{{ Fa::money($row['balance']) }}</td>
                        <td class="no-print">
                            @if ($row['payment'])
                                <div class="flex justify-end gap-1">
                                    @unless ($row['payment']->is_cleared)<form method="post" action="{{ route('admin.payments.clear', $row['payment']) }}">@csrf<button class="btn-soft">وصول شد</button></form>@endunless
                                    <form method="post" action="{{ route('admin.payments.destroy', $row['payment']) }}" data-confirm="این دریافتی حذف شود؟">@csrf @method('delete')<button class="icon-btn" aria-label="حذف"><x-icon name="trash"/></button></form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty <tr><td colspan="6" class="muted">هنوز تراکنشی ثبت نشده.</td></tr> @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
