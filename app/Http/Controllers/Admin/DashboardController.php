<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Support\Fa;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $balances = Customer::withBalance()->get();
        $month = Fa::monthStart();

        return view('admin.dashboard', [
            'receivable' => $balances->where('balance', '>', 0)->sum('balance'),
            'monthSales' => Invoice::whereDate('invoice_date', '>=', $month)->sum('total_amount'),
            'monthReceived' => Payment::where('is_cleared', true)->whereDate('paid_on', '>=', $month)->sum('amount'),
            'pendingCheques' => Payment::where('is_cleared', false)->sum('amount'),
            'productCount' => Product::count(),
            'debtors' => $balances->where('balance', '>', 0)->sortByDesc('balance')->take(5),
            'invoices' => Invoice::latest('id')->take(5)->get(),
            'cheques' => Payment::with('customer')->where('is_cleared', false)->orderByRaw('coalesce(due_on, paid_on)')->take(5)->get(),
        ]);
    }
}
