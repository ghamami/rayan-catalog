@extends('layouts.admin')
@section('title', 'محصولات')
@php use App\Support\Fa; @endphp
@section('content')
<x-product-tabs/>
<div class="mb-3 flex flex-wrap gap-2">
    <input type="search" data-filter-search class="input flex-1 basis-48" placeholder="جست‌وجوی نام یا کد…" aria-label="جست‌وجو">
    <select data-filter-category class="input w-40!" aria-label="دسته">
        <option value="">همه‌ی دسته‌ها</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
    </select>
    <a href="{{ route('admin.products.create') }}" class="btn-primary"><x-icon name="plus"/>محصول جدید</a>
</div>
<p class="muted mb-2" data-reorder-status aria-live="polite">برای تغییر ترتیب، آیکون سه‌خط را بکشید.</p>
<div data-filter-list data-reorder="{{ route('admin.products.reorder') }}" class="space-y-2">
    @foreach ($products as $p)
        <div data-item data-id="{{ $p->id }}" data-category="{{ $p->category_id }}" data-search="{{ $p->searchText() }}" class="card flex items-center gap-2 p-2! sm:gap-3">
            <span data-handle class="icon-btn cursor-grab touch-none select-none" title="جابه‌جایی"><x-icon name="drag"/></span>
            @if ($p->image_path)<img src="{{ $p->thumbUrl() }}" alt="" loading="lazy" class="size-14 shrink-0 rounded-xl object-cover">
            @else <span class="grid size-14 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-400 dark:bg-slate-800"><x-icon name="image"/></span>@endif
            <div class="min-w-0 flex-1">
                <p class="line-clamp-2 font-bold break-words">{{ $p->name }}</p>
                <p class="muted truncate">{{ Fa::money($p->price) }} تومان @if($p->category) · {{ $p->category->name }} @endif @unless($p->is_active) · <span class="text-amber-600">پنهان</span> @endunless</p>
            </div>
            <a href="{{ route('admin.products.edit', $p) }}" class="icon-btn" aria-label="ویرایش"><x-icon name="edit"/></a>
            <form method="post" action="{{ route('admin.products.destroy', $p) }}" data-confirm="این محصول حذف شود؟">@csrf @method('delete')<button class="icon-btn hover:text-rose-600!" aria-label="حذف"><x-icon name="trash"/></button></form>
        </div>
    @endforeach
</div>
<p data-empty @if($products->isNotEmpty()) hidden @endif class="muted py-12 text-center">محصولی نیست.</p>
@endsection
