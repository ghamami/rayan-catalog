<?php

use App\Support\Fa;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** فاکتورهای قبلی را به دفتر مشتریان وصل می‌کند و وضعیت پرداخت آن‌ها را حفظ می‌کند */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $ids = [];
            foreach (DB::table('invoices')->orderBy('id')->get() as $invoice) {
                $key = Fa::normalize($invoice->customer_name);
                $ids[$key] ??= DB::table('customers')->insertGetId([
                    'name' => trim($invoice->customer_name),
                    'search_text' => $key,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $total = round((float) $invoice->total_amount);
                $paid = $invoice->status === 'paid';
                $pending = $invoice->status === 'pending';

                DB::table('invoices')->where('id', $invoice->id)->update([
                    'customer_id' => $ids[$key],
                    'paid_amount' => $paid ? $total : 0,
                    'pending_amount' => $pending ? $total : 0,
                ]);

                if (($paid || $pending) && $total > 0) {
                    DB::table('payments')->insert([
                        'customer_id' => $ids[$key],
                        'invoice_id' => $invoice->id,
                        'amount' => $total,
                        'paid_on' => $invoice->invoice_date,
                        'method' => 'other',
                        'is_cleared' => $paid,
                        'note' => 'منتقل‌شده از نسخه‌ی قبلی',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void {}
};
