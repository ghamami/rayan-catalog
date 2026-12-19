<?php

namespace App\Services;

use App\Models\Customer;

/**
 * دریافتی‌های هر مشتری را روی فاکتورهایش تقسیم می‌کند:
 * اول فاکتورِ مشخص‌شده، باقی‌مانده اول مانده‌ی اول دوره و بعد قدیمی‌ترین فاکتورها.
 */
class Ledger
{
    public static function recalculate(Customer $customer): void
    {
        $invoices = $customer->invoices()->orderBy('invoice_date')->orderBy('id')->get()->keyBy('id');
        $payments = $customer->payments()->orderBy('paid_on')->orderBy('id')->get();

        $paid = $invoices->map(fn () => 0.0)->all();
        $pending = $paid;
        $opening = max(0, $customer->opening_balance);
        $credit = max(0, -$customer->opening_balance);

        $spread = function (float $amount, array &$bucket, ?int $first) use ($invoices, &$paid, &$pending, &$opening) {
            $apply = function (int $id) use (&$amount, &$bucket, $invoices, &$paid, &$pending) {
                $room = $invoices[$id]->total_amount - $paid[$id] - $pending[$id];
                $take = max(0, min($room, $amount));
                $bucket[$id] += $take;
                $amount -= $take;
            };
            if ($first && $invoices->has($first)) {
                $apply($first);
            }
            $take = min($opening, $amount);
            $opening -= $take;
            $amount -= $take;
            foreach ($invoices->keys() as $id) {
                if ($amount <= 0) {
                    break;
                }
                $apply($id);
            }
        };

        // اول پول‌های وصول‌شده، بعد چک‌های در انتظار
        foreach ($payments->where('is_cleared', true) as $p) {
            $spread($p->amount, $paid, $p->invoice_id);
        }
        if ($credit > 0) {
            $spread($credit, $paid, null);
        }
        foreach ($payments->where('is_cleared', false) as $p) {
            $spread($p->amount, $pending, $p->invoice_id);
        }

        foreach ($invoices as $id => $invoice) {
            $invoice->forceFill([
                'paid_amount' => $paid[$id],
                'pending_amount' => $pending[$id],
                'status' => $paid[$id] >= $invoice->total_amount ? 'paid' : ($pending[$id] > 0 ? 'pending' : 'unpaid'),
            ])->save();
        }
    }
}
