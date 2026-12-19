<?php

namespace App\Services;

use App\Models\PriceBatch;
use App\Models\Product;
use App\Support\Fa;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** تغییر گروهی قیمت‌ها با پیش‌نمایش و امکان برگشت */
class PriceUpdater
{
    /** @return Collection<int,array{id:int,name:string,old:float,new:float}> */
    public static function preview(array $rule): Collection
    {
        return Product::query()
            ->when($rule['category'] === 'none', fn ($q) => $q->whereNull('category_id'))
            ->when(is_numeric($rule['category']), fn ($q) => $q->where('category_id', (int) $rule['category']))
            ->orderBy('sort_order')->orderBy('id')->get()
            ->map(function (Product $p) use ($rule) {
                $sign = $rule['direction'] === 'down' ? -1 : 1;
                $new = $rule['type'] === 'percent'
                    ? $p->price * (1 + $sign * $rule['value'] / 100)
                    : $p->price + $sign * $rule['value'];
                $step = max(1, (int) $rule['round']);
                $new = max(0, round($new / $step) * $step);

                return ['id' => $p->id, 'name' => $p->name, 'old' => $p->price, 'new' => (float) $new];
            })
            ->filter(fn ($row) => $row['old'] != $row['new'])
            ->values();
    }

    public static function apply(array $rule, string $scopeName): int
    {
        return DB::transaction(function () use ($rule, $scopeName) {
            $rows = self::preview($rule);
            if ($rows->isEmpty()) {
                return 0;
            }
            foreach ($rows as $row) {
                Product::whereKey($row['id'])->update(['price' => $row['new']]);
            }
            PriceBatch::create([
                'description' => sprintf(
                    '%s %s%s — %s',
                    $rule['direction'] === 'down' ? 'کاهش' : 'افزایش',
                    Fa::digits($rule['value'] + 0),
                    $rule['type'] === 'percent' ? '٪' : ' تومان',
                    $scopeName
                ),
                'changes' => $rows->map(fn ($r) => [$r['id'], $r['old'], $r['new']])->all(),
            ]);

            return $rows->count();
        });
    }

    /** فقط محصولاتی برمی‌گردند که بعد از این تغییر دستی ویرایش نشده‌اند */
    public static function undo(PriceBatch $batch): int
    {
        return DB::transaction(function () use ($batch) {
            $count = 0;
            foreach ($batch->changes as [$id, $old, $new]) {
                $product = Product::find($id);
                if ($product && abs($product->price - $new) < 0.01) {
                    $product->update(['price' => $old]);
                    $count++;
                }
            }
            $batch->update(['undone_at' => now()]);

            return $count;
        });
    }
}
