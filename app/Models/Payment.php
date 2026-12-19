<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public const METHODS = ['cash' => 'نقد', 'card' => 'کارت‌خوان', 'transfer' => 'کارت به کارت / حواله', 'cheque' => 'چک', 'other' => 'سایر'];

    protected $fillable = ['customer_id', 'invoice_id', 'amount', 'paid_on', 'method', 'is_cleared', 'due_on', 'note'];

    protected $casts = ['amount' => 'float', 'paid_on' => 'date', 'due_on' => 'date', 'is_cleared' => 'boolean'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
