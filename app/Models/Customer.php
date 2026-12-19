<?php

namespace App\Models;

use App\Support\Fa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['name', 'phone', 'address', 'note', 'opening_balance'];

    protected $casts = ['opening_balance' => 'float', 'balance' => 'float'];

    protected static function booted(): void
    {
        static::saving(fn (self $c) => $c->search_text = mb_substr(Fa::normalize($c->name.' '.$c->phone), 0, 600));
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /** مانده‌حساب: مثبت یعنی مشتری بدهکار است. چک وصول‌نشده حساب نمی‌شود. */
    public function scopeWithBalance(Builder $query): Builder
    {
        return $query->select('customers.*')->selectRaw(
            'customers.opening_balance
             + coalesce((select sum(total_amount) from invoices where invoices.customer_id = customers.id), 0)
             - coalesce((select sum(amount) from payments where payments.customer_id = customers.id and payments.is_cleared = 1), 0) as balance'
        );
    }
}
