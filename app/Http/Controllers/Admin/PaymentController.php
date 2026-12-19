<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Payment;
use App\Services\Ledger;
use App\Support\Fa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function store(Request $request, Customer $customer)
    {
        $request->merge([
            'amount' => Fa::number($request->input('amount')),
            'date' => Fa::parseJalali($request->input('paid_on')),
            'due' => $request->filled('due_on') ? (Fa::parseJalali($request->input('due_on')) ?? 'invalid') : null,
        ]);
        $data = $request->validate([
            'amount' => 'required|numeric|min:1|max:999999999999',
            'date' => 'required|date',
            'due' => 'nullable|date',
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'invoice_id' => ['nullable', Rule::exists('invoices', 'id')->where('customer_id', $customer->id)],
            'note' => 'nullable|string|max:255',
        ], [], ['amount' => 'مبلغ', 'date' => 'تاریخ دریافت', 'due' => 'سررسید']);

        DB::transaction(function () use ($data, $customer) {
            $customer->payments()->create([
                'amount' => round($data['amount']),
                'paid_on' => $data['date'],
                'due_on' => $data['due'] ?? null,
                'method' => $data['method'],
                'invoice_id' => $data['invoice_id'] ?? null,
                'note' => $data['note'] ?? null,
                'is_cleared' => $data['method'] !== 'cheque',
            ]);
            Ledger::recalculate($customer);
        });

        return back()->with('ok', $data['method'] === 'cheque' ? 'چک ثبت شد؛ بعد از وصول آن را تأیید کنید.' : 'دریافتی ثبت شد.');
    }

    public function clear(Payment $payment)
    {
        DB::transaction(function () use ($payment) {
            $payment->update(['is_cleared' => true]);
            Ledger::recalculate($payment->customer);
        });

        return back()->with('ok', 'وصول ثبت شد.');
    }

    public function destroy(Payment $payment)
    {
        DB::transaction(function () use ($payment) {
            $customer = $payment->customer;
            $payment->delete();
            Ledger::recalculate($customer);
        });

        return back()->with('ok', 'دریافتی حذف شد.');
    }
}
