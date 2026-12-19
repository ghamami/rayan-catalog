<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\Fa;
use App\Support\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index()
    {
        return view('admin.products.index', [
            'products' => Product::with('category')->orderBy('sort_order')->orderBy('id')->get(),
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return $this->form(new Product(['unit' => 'عدد', 'is_active' => true]));
    }

    public function edit(Product $product)
    {
        return $this->form($product);
    }

    private function form(Product $product)
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->save($request, new Product(['sort_order' => (int) Product::max('sort_order') + 1]));

        return $request->boolean('another')
            ? redirect()->route('admin.products.create')->with('ok', 'محصول ذخیره شد؛ بعدی را وارد کنید.')
            : redirect()->route('admin.products.index')->with('ok', 'محصول اضافه شد.');
    }

    public function update(Request $request, Product $product)
    {
        $this->save($request, $product);

        return redirect()->route('admin.products.index')->with('ok', 'محصول بروزرسانی شد.');
    }

    private function save(Request $request, Product $product): void
    {
        $request->merge(['price' => Fa::number($request->input('price'))]);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:60',
            'unit' => 'required|string|max:30',
            'price' => 'required|numeric|min:0|max:999999999999',
            'description' => 'nullable|string|max:5000',
            'category_id' => 'nullable|exists:categories,id',
            'image' => 'nullable|file|max:15360',
        ], [], ['name' => 'نام', 'price' => 'قیمت', 'unit' => 'واحد', 'image' => 'عکس']);

        unset($data['image']);
        $data['is_active'] = $request->boolean('is_active');
        $old = [$product->image_path, $product->thumb_path];

        if ($file = $request->file('image')) {
            [$data['image_path'], $data['thumb_path']] = ImageStore::put($file->getRealPath(), 'products');
        } elseif ($request->boolean('remove_image')) {
            $data['image_path'] = $data['thumb_path'] = null;
        }

        $product->fill($data)->save();

        if (array_key_exists('image_path', $data)) {
            ImageStore::delete(...$old);
        }
    }

    public function destroy(Product $product)
    {
        $product->delete();
        ImageStore::delete($product->image_path, $product->thumb_path);

        return redirect()->route('admin.products.index')->with('ok', 'محصول حذف شد.');
    }

    public function reorder(Request $request)
    {
        $data = $request->validate(['order' => 'required|array', 'order.*' => 'integer']);

        DB::transaction(function () use ($data) {
            foreach (array_values($data['order']) as $index => $id) {
                Product::whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json(['ok' => true]);
    }
}
