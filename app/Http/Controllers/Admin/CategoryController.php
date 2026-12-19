<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories', ['categories' => Category::withCount('products')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        Category::create($this->data($request));

        return back()->with('ok', 'دسته اضافه شد.');
    }

    public function update(Request $request, Category $category)
    {
        $category->update($this->data($request, $category));

        return back()->with('ok', 'دسته ذخیره شد.');
    }

    public function destroy(Category $category)
    {
        $category->delete();

        return back()->with('ok', 'دسته حذف شد؛ محصولاتش بدون دسته ماندند.');
    }

    private function data(Request $request, ?Category $category = null): array
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->ignore($category)],
            'sort_order' => 'nullable|integer|min:0|max:100000',
        ], [], ['name' => 'نام دسته']);
        $data['sort_order'] ??= 0;

        return $data;
    }
}
