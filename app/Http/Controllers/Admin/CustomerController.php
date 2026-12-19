<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\Ledger;
use App\Support\Fa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $q = Fa::normalize($request->query('q'));
        $all = Customer::withBalance()
            ->when($q !== '', fn ($query) => $query->where('search_text', 'like', "%{$q}%"))
            ->orderBy('name')->get();

        $customers = match ($request->query('filter')) {
            'debtor' => $all->where('balance', '>', 0)->sortByDesc('balance'),
            'creditor' => $all->where('balance', '<', 0),
            default => $all,
        };

        return view('admin.customers.index', [
            'customers' => $customers,
            'receivable' => $all->where('balance', '>', 0)->sum('balance'),
        ]);
    }

    public function create()
    {
        return view('admin.customers.form', ['customer' => new Customer]);
    }

    public function edit(Customer $customer)
    {
        return view('admin.customers.form', compact('customer'));
    }

    public function store(Request $request)
    {
        $customer = Customer::create($this->data($request));

        return redirect()->route('admin.customers.show', $customer)->with('ok', 'مشتری اضافه شد.');
    }

    public function update(Request $request, Customer $customer)
    {
        DB::transaction(function () use ($request, $customer) {
            $customer->update($this->data($request));
            $customer->invoices()->update(['customer_name' => $customer->name]);
            Ledger::recalculate($customer);
        });

        return redirect()->route('admin.customers.show', $customer)->with('ok', 'مشخصات مشتری ذخیره شد.');
    }

    /** دفتر حساب مشتری: سابقه‌ی خرید، دریافتی‌ها و مانده */
    public function show(Customer $customer)
    {
        $invoices = $customer->invoices()->get();
        $payments = $customer->payments()->get();

        $rows = $invoices->map(fn ($i) => ['date' => $i->invoice_date, 'order' => 0, 'id' => $i->id, 'invoice' => $i, 'payment' => null, 'debit' => $i->total_amount, 'credit' => 0])
            ->concat($payments->map(fn ($p) => ['date' => $p->paid_on, 'order' => 1, 'id' => $p->id, 'invoice' => null, 'payment' => $p, 'debit' => 0, 'credit' => $p->is_cleared ? $p->amount : 0]))
            ->sortBy([['date', 'asc'], ['order', 'asc'], ['id', 'asc']])->values();

        $running = $customer->opening_balance;
        $rows = $rows->map(function ($row) use (&$running) {
            $running += $row['debit'] - $row['credit'];

            return $row + ['balance' => $running];
        });

        return view('admin.customers.show', [
            'customer' => $customer,
            'rows' => $rows,
            'balance' => $running,
            'bought' => $invoices->sum('total_amount'),
            'received' => $payments->where('is_cleared', true)->sum('amount'),
            'pending' => $payments->where('is_cleared', false)->sum('amount'),
        ]);
    }

    public function destroy(Customer $customer)
    {
        if ($customer->invoices()->exists()) {
            return back()->withErrors(['customer' => 'این مشتری فاکتور دارد و حذف نمی‌شود. اول فاکتورها را حذف کنید.']);
        }
        $customer->delete();

        return redirect()->route('admin.customers.index')->with('ok', 'مشتری حذف شد.');
    }

    private function data(Request $request): array
    {
        $request->merge(['opening_balance' => Fa::number($request->input('opening_balance') ?: 0)]);

        return $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:500',
            'note' => 'nullable|string|max:2000',
            'opening_balance' => 'required|numeric|min:-999999999999|max:999999999999',
        ], [], ['name' => 'نام', 'opening_balance' => 'مانده‌ی اول دوره']);
    }
}
