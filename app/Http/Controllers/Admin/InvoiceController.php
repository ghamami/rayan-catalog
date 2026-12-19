<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Setting;
use App\Services\Ledger;
use App\Support\Fa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $q = Fa::normalize($request->query('q'));
        $state = $request->query('state');

        $invoices = Invoice::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('id', (int) $q)
                ->orWhereHas('customer', fn ($c) => $c->where('search_text', 'like', "%{$q}%"))))
            ->when($state === 'paid', fn ($query) => $query->whereColumn('paid_amount', '>=', 'total_amount'))
            ->when($state === 'open', fn ($query) => $query->whereColumn('paid_amount', '<', 'total_amount'))
            ->when($state === 'pending', fn ($query) => $query->where('pending_amount', '>', 0))
            ->latest('invoice_date')->latest('id')
            ->paginate(30)->withQueryString();

        return view('admin.invoices.index', compact('invoices'));
    }

    public function create(Request $request)
    {
        return $this->form(new Invoice(['invoice_date' => now(), 'vat_percent' => 0, 'discount' => 0]), Customer::find($request->query('customer')));
    }

    public function edit(Invoice $invoice)
    {
        return $this->form($invoice->load('items'), $invoice->customer);
    }

    private function form(Invoice $invoice, ?Customer $customer)
    {
        return view('admin.invoices.form', [
            'invoice' => $invoice,
            'customer' => $customer,
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'phone']),
            'products' => Product::orderBy('sort_order')->get()->map(fn ($p) => [
                'id' => $p->id, 'name' => $p->name, 'code' => $p->code, 'unit' => $p->unit,
                'price' => (int) round($p->price), 'thumb' => $p->thumbUrl(),
                'search' => Fa::normalize($p->name.' '.$p->code),
            ]),
            'columns' => Setting::map()['custom_columns'],
        ]);
    }

    public function store(Request $request)
    {
        $invoice = $this->save($request, new Invoice);

        return redirect()->route('admin.invoices.show', $invoice)->with('ok', 'فاکتور ثبت شد.');
    }

    public function update(Request $request, Invoice $invoice)
    {
        $this->save($request, $invoice);

        return redirect()->route('admin.invoices.show', $invoice)->with('ok', 'فاکتور بروزرسانی شد.');
    }

    public function show(Invoice $invoice)
    {
        $invoice->load('items', 'customer');
        $settings = Setting::map();
        // ستون‌های فعلی به‌علاوه‌ی ستون‌هایی که در این فاکتور مقدار دارند
        $columns = collect($settings['custom_columns'])->pluck('name')
            ->merge($invoice->items->flatMap(fn ($i) => array_keys(array_filter($i->custom_fields ?? [], fn ($v) => (string) $v !== ''))))
            ->unique()
            ->filter(fn ($name) => $invoice->items->contains(fn ($i) => (string) ($i->custom_fields[$name] ?? '') !== ''))
            ->values();

        return view('admin.invoices.show', compact('invoice', 'settings', 'columns'));
    }

    public function destroy(Invoice $invoice)
    {
        DB::transaction(function () use ($invoice) {
            $customer = $invoice->customer;
            $invoice->delete();
            if ($customer) {
                Ledger::recalculate($customer);
            }
        });

        return redirect()->route('admin.invoices.index')->with('ok', 'فاکتور حذف شد. دریافتی‌ها در حساب مشتری باقی ماندند.');
    }

    private function save(Request $request, Invoice $invoice): Invoice
    {
        $items = collect($request->input('items', []))
            ->filter(fn ($i) => is_array($i) && trim((string) ($i['description'] ?? '')) !== '')
            ->map(function ($i) {
                $i['quantity'] = Fa::number($i['quantity'] ?? null);
                $i['unit_price'] = Fa::number($i['unit_price'] ?? null);

                return $i;
            })->values()->all();

        $request->merge([
            'items' => $items,
            'date' => Fa::parseJalali($request->input('invoice_date')),
            'vat_percent' => Fa::number($request->input('vat_percent') ?: 0),
            'discount' => Fa::number($request->input('discount') ?: 0),
        ]);

        $data = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'nullable|string|max:30',
            'date' => 'required|date',
            'vat_percent' => 'required|numeric|min:0|max:100',
            'discount' => 'required|numeric|min:0',
            'note' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1|max:300',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.description' => 'required|string|max:255',
            'items.*.quantity' => 'required|integer|min:1|max:1000000',
            'items.*.unit_price' => 'required|numeric|min:0|max:999999999999',
            'items.*.custom_fields' => 'nullable|array',
            'items.*.custom_fields.*' => 'nullable|string|max:255',
        ], [], ['date' => 'تاریخ فاکتور', 'items' => 'اقلام', 'customer_name' => 'نام مشتری']);

        $subtotal = collect($data['items'])->sum(fn ($i) => $i['quantity'] * $i['unit_price']);
        if ($data['discount'] > $subtotal) {
            throw ValidationException::withMessages(['discount' => 'تخفیف از جمع فاکتور بیشتر است.']);
        }
        $total = round(($subtotal - $data['discount']) * (1 + $data['vat_percent'] / 100));

        return DB::transaction(function () use ($data, $invoice, $total) {
            $previous = $invoice->customer;
            $customer = ! empty($data['customer_id']) ? Customer::findOrFail($data['customer_id']) : null;
            if (! $customer) {
                $name = trim($data['customer_name']);
                $customer = Customer::where('name', $name)->first()
                    ?? Customer::create(['name' => $name, 'phone' => $data['customer_phone'] ?? null]);
            }

            $invoice->fill([
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'invoice_date' => $data['date'],
                'vat_percent' => $data['vat_percent'],
                'discount' => $data['discount'],
                'total_amount' => $total,
                'note' => $data['note'] ?? null,
            ])->save();

            $invoice->items()->delete();
            foreach ($data['items'] as $item) {
                $invoice->items()->create([
                    'product_id' => $item['product_id'] ?? null,
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'custom_fields' => array_filter($item['custom_fields'] ?? [], fn ($v) => (string) $v !== '') ?: null,
                ]);
            }

            // اگر فاکتور به مشتری دیگری منتقل شد، دریافتی‌های همان فاکتور هم منتقل شوند
            if ($previous && $previous->id !== $customer->id) {
                $invoice->payments()->update(['customer_id' => $customer->id]);
                Ledger::recalculate($previous);
            }
            Ledger::recalculate($customer);

            return $invoice;
        });
    }
}
