<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = ['customer_id', 'customer_name', 'invoice_date', 'vat_percent', 'discount', 'total_amount', 'status', 'note'];

    protected $casts = [
        'invoice_date' => 'date',
        'vat_percent' => 'float',
        'discount' => 'float',
        'total_amount' => 'float',
        'paid_amount' => 'float',
        'pending_amount' => 'float',
    ];

    public const STATES = ['paid' => 'تسویه‌شده', 'partial' => 'بخشی پرداخت‌شده', 'pending' => 'در انتظار وصول', 'unpaid' => 'پرداخت‌نشده'];

    public function items()
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function remaining(): float
    {
        return max(0, $this->total_amount - $this->paid_amount);
    }

    public function state(): string
    {
        return match (true) {
            $this->remaining() <= 0 => 'paid',
            $this->pending_amount > 0 => 'pending',
            $this->paid_amount > 0 => 'partial',
            default => 'unpaid',
        };
    }
}
