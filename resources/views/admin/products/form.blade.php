@extends('layouts.admin')
@section('title', $product->exists ? 'ویرایش محصول' : 'محصول جدید')
@section('content')
<form method="post" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="grid gap-4 md:grid-cols-[18rem_1fr]">
    @csrf
    @if ($product->exists) @method('put') @endif
    <div class="card self-start" data-image-box>
        <img data-image-preview src="{{ $product->imageUrl() }}" alt="" @unless($product->image_path) hidden @endunless class="mb-3 aspect-square w-full rounded-xl bg-white object-contain">
        <label class="btn-soft w-full"><x-icon name="image"/>انتخاب یا گرفتن عکس
            <input type="file" name="image" accept="image/*,.heic,.heif" data-image-input class="sr-only">
        </label>
        <p data-image-note class="muted mt-2" aria-live="polite">هر عکسی به‌صورت خودکار WebP و سبک می‌شود.</p>
        @if ($product->image_path)<label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_image" value="1" data-image-remove class="size-4 accent-rose-600"> حذف عکس فعلی</label>@endif
    </div>
    <div class="card space-y-4">
        <label class="block"><span class="label">نام محصول *</span><input class="input" name="name" value="{{ old('name', $product->name) }}" required maxlength="255"></label>
        <div class="grid grid-cols-2 gap-3">
            <label class="block"><span class="label">قیمت (تومان) *</span><input class="input" name="price" data-money inputmode="numeric" required value="{{ old('price', $product->price !== null ? (int) round($product->price) : '') }}"></label>
            <label class="block"><span class="label">واحد *</span><input class="input" name="unit" list="units" required value="{{ old('unit', $product->unit) }}"><datalist id="units"><option value="عدد"><option value="بسته"><option value="کارتن"><option value="کیلو"><option value="متر"></datalist></label>
            <label class="block"><span class="label">دسته</span><select class="input" name="category_id"><option value="">بدون دسته</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></label>
            <label class="block"><span class="label">کد کالا</span><input class="input" name="code" value="{{ old('code', $product->code) }}"></label>
        </div>
        <label class="block"><span class="label">توضیحات</span><textarea class="input" name="description" rows="4">{{ old('description', $product->description) }}</textarea></label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="size-4 accent-brand-600" @checked($errors->any() ? old('is_active') : $product->is_active)> نمایش در کاتالوگ</label>
        <div class="flex flex-wrap gap-2">
            <button class="btn-primary flex-1">ذخیره</button>
            @unless ($product->exists)<button class="btn-soft" name="another" value="1">ذخیره و بعدی</button>@endunless
            <a href="{{ route('admin.products.index') }}" class="btn-soft">انصراف</a>
        </div>
    </div>
</form>
@endsection
