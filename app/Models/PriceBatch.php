<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceBatch extends Model
{
    protected $fillable = ['description', 'changes', 'undone_at'];

    protected $casts = ['changes' => 'array', 'undone_at' => 'datetime'];
}
