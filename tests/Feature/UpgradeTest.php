<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** دیتابیس نسخه‌ی قبلی با داده، سپس ارتقا */
class UpgradeTest extends TestCase
{
    public function test_existing_data_survives_upgrade(): void
    {
        Artisan::call('db:wipe');
        \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
        $old = glob(database_path('migrations/{0001,2025}*.php'), GLOB_BRACE);
        Artisan::call('migrate', ['--path' => $old, '--realpath' => true]);
        DB::table('products')->insert(['name' => 'قدیمی', 'price' => 5000, 'image_path' => 'products/a.jpg', 'sort_order' => 1]);
        foreach ([['علی', 'paid', 1000], ['علي', 'unpaid', 2000], ['رضا', 'pending', 3000]] as $i => [$name, $status, $total]) {
            DB::table('invoices')->insert(['id' => $i + 1, 'customer_name' => $name, 'invoice_date' => '2025-11-02', 'total_amount' => $total, 'vat_percent' => 0, 'status' => $status]);
            DB::table('invoice_items')->insert(['invoice_id' => $i + 1, 'description' => 'x', 'quantity' => 1, 'unit_price' => $total]);
        }

        Artisan::call('migrate');

        $this->assertSame(2, Customer::count());
        $this->assertSame(3, DB::table('invoice_items')->count());
        $this->assertSame(['paid', 'unpaid', 'pending'], Invoice::orderBy('id')->get()->map->state()->all());
        $this->assertSame([2000.0, 3000.0], Customer::withBalance()->orderBy('customers.id')->get()->pluck('balance')->map(fn ($b) => (float) $b)->all());
        $this->assertDatabaseHas('products', ['name' => 'قدیمی', 'unit' => 'عدد', 'is_active' => 1]);
    }
}
