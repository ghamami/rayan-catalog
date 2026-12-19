<?php

namespace App\Models;

use App\Support\Fa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    protected $fillable = ['name', 'code', 'unit', 'price', 'description', 'category_id', 'is_active', 'image_path', 'thumb_path', 'sort_order'];

    protected $casts = ['is_active' => 'boolean', 'price' => 'float'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    public function thumbUrl(): ?string
    {
        return $this->thumb_path ? Storage::disk('public')->url($this->thumb_path) : $this->imageUrl();
    }

    public function searchText(): string
    {
        return Fa::normalize($this->name.' '.$this->code.' '.$this->category?->name);
    }
}
