<nav class="mb-4 flex gap-2 overflow-x-auto">
    <a href="{{ route('admin.products.index') }}" @class(['chip', 'chip-on' => request()->is('admin/products*')])>محصولات</a>
    <a href="{{ route('admin.categories.index') }}" @class(['chip', 'chip-on' => request()->is('admin/categories*')])>دسته‌بندی‌ها</a>
    <a href="{{ route('admin.prices.index') }}" @class(['chip', 'chip-on' => request()->is('admin/prices*')])>تغییر گروهی قیمت</a>
</nav>
