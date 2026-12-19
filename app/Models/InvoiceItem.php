<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    protected $fillable = ['invoice_id', 'product_id', 'description', 'quantity', 'unit_price', 'custom_fields'];

    protected $casts = ['custom_fields' => 'array', 'quantity' => 'int', 'unit_price' => 'float'];
}
