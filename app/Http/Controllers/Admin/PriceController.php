<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PriceBatch;
use App\Services\PriceUpdater;
use App\Support\Fa;
use Illuminate\Http\Request;

class PriceController extends Controller
{
    public function index(Request $request)
    {
        $rule = $request->filled('value') ? $this->rule($request) : null;

        return view('admin.prices', [
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
            'rule' => $rule,
            'preview' => $rule ? PriceUpdater::preview($rule) : null,
            'batches' => PriceBatch::latest('id')->take(10)->get(),
        ]);
    }

    public function apply(Request $request)
    {
        $rule = $this->rule($request);
        $scope = match (true) {
            $rule['category'] === 'all' => 'همه‌ی محصولات',
            $rule['category'] === 'none' => 'محصولات بدون دسته',
            default => 'دسته‌ی '.Category::findOrFail($rule['category'])->name,
        };
        $count = PriceUpdater::apply($rule, $scope);

        return redirect()->route('admin.prices.index')->with('ok', 'قیمت '.Fa::digits($count).' محصول تغییر کرد.');
    }

    public function undo(PriceBatch $batch)
    {
        abort_if($batch->undone_at, 409);
        $count = PriceUpdater::undo($batch);

        return back()->with('ok', 'قیمت '.Fa::digits($count).' محصول برگشت.');
    }

    private function rule(Request $request): array
    {
        $request->merge(['value' => Fa::number($request->input('value'))]);

        return $request->validate([
            'category' => ['required', 'regex:/^(all|none|\d+)$/'],
            'direction' => 'required|in:up,down',
            'type' => 'required|in:percent,amount',
            'value' => ['required', 'numeric', 'gt:0', $request->input('type') === 'percent' ? 'max:500' : 'max:999999999'],
            'round' => 'required|in:1,100,500,1000,5000,10000',
        ], [], ['value' => 'مقدار تغییر']);
    }
}
