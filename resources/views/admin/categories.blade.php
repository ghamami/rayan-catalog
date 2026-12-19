@extends('layouts.admin')
@section('title', 'دسته‌بندی‌ها')
@php use App\Support\Fa; @endphp
@section('content')
<x-product-tabs/>
<form method="post" action="{{ route('admin.categories.store') }}" class="card mb-4 flex flex-wrap gap-2">
    @csrf
    <input class="input flex-1 basis-48" name="name" placeholder="نام دسته‌ی جدید" required aria-label="نام دسته">
    <input class="input w-24!" name="sort_order" type="number" min="0" placeholder="ترتیب" aria-label="ترتیب">
    <button class="btn-primary"><x-icon name="plus"/>افزودن</button>
</form>
<div class="space-y-2">
    @forelse ($categories as $c)
        <div class="card flex flex-wrap items-center gap-2 p-3!">
            <form method="post" action="{{ route('admin.categories.update', $c) }}" class="flex min-w-0 flex-1 flex-wrap gap-2">
                @csrf @method('put')
                <input class="input flex-1 basis-32" name="name" value="{{ $c->name }}" required aria-label="نام دسته">
                <input class="input w-20!" name="sort_order" type="number" min="0" value="{{ $c->sort_order }}" aria-label="ترتیب">
                <button class="btn-soft">ذخیره</button>
            </form>
            <span class="muted">{{ Fa::digits($c->products_count) }} کالا</span>
            <form method="post" action="{{ route('admin.categories.destroy', $c) }}" data-confirm="دسته حذف شود؟ محصولات حذف نمی‌شوند.">@csrf @method('delete')<button class="icon-btn" aria-label="حذف"><x-icon name="trash"/></button></form>
        </div>
    @empty <p class="muted py-8 text-center">هنوز دسته‌ای ندارید. بعد از ساخت دسته، آن را در فرم محصول انتخاب کنید.</p> @endforelse
</div>
@endsection
