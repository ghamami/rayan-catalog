@extends('layouts.admin')
@section('title', $customer->exists ? 'ویرایش مشتری' : 'مشتری جدید')
@section('content')
<form method="post" action="{{ $customer->exists ? route('admin.customers.update', $customer) : route('admin.customers.store') }}" class="card max-w-xl space-y-4">
    @csrf
    @if ($customer->exists) @method('put') @endif
    <label class="block"><span class="label">نام *</span><input class="input" name="name" required value="{{ old('name', $customer->name) }}"></label>
    <label class="block"><span class="label">تلفن</span><input class="input" name="phone" inputmode="tel" value="{{ old('phone', $customer->phone) }}"></label>
    <label class="block"><span class="label">نشانی</span><textarea class="input" name="address" rows="2">{{ old('address', $customer->address) }}</textarea></label>
    <label class="block"><span class="label">مانده‌ی اول دوره (تومان)</span><input class="input" name="opening_balance" data-money value="{{ old('opening_balance', (int) $customer->opening_balance) }}"><span class="muted">بدهی قبلی مشتری. اگر او طلبکار است، عدد را با منفی بنویسید.</span></label>
    <label class="block"><span class="label">یادداشت</span><textarea class="input" name="note" rows="2">{{ old('note', $customer->note) }}</textarea></label>
    <button class="btn-primary w-full">ذخیره</button>
</form>
@endsection
