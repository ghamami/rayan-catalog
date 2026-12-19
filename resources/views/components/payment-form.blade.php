@props(['customer', 'invoice' => null, 'amount' => null])
@php use App\Models\Payment; use App\Support\Fa; @endphp
<form method="post" action="{{ route('admin.payments.store', $customer) }}" class="grid grid-cols-2 gap-3" autocomplete="off">
    @csrf
    @if ($invoice)<input type="hidden" name="invoice_id" value="{{ $invoice->id }}">@endif
    <label><span class="label">مبلغ (تومان)</span><input class="input" name="amount" data-money inputmode="numeric" required value="{{ old('amount', $amount) }}"></label>
    <label><span class="label">روش</span><select class="input" name="method">@foreach (Payment::METHODS as $k => $l)<option value="{{ $k }}" @selected(old('method') === $k)>{{ $l }}</option>@endforeach</select></label>
    <label><span class="label">تاریخ دریافت</span><input class="input" name="paid_on" data-jdp required dir="ltr" value="{{ old('paid_on', Fa::jalali(now())) }}"></label>
    <label><span class="label">سررسید چک</span><input class="input" name="due_on" data-jdp dir="ltr" value="{{ old('due_on') }}"></label>
    <label class="col-span-2"><span class="label">توضیح (شماره‌ی چک و…)</span><input class="input" name="note" value="{{ old('note') }}"></label>
    <button class="btn-primary col-span-2">ثبت دریافتی</button>
</form>
