<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // نام محصول
            $table->decimal('price', 15, 2); // قیمت محصول
            $table->text('description')->nullable(); // توضیحات (می‌تواند خالی باشد)
            $table->string('image_path')->nullable(); // مسیر عکس (می‌تواند خالی باشد)

            // ستون کلیدی برای ترتیب‌دهی با درگ و دراپ
            $table->integer('sort_order')->default(0);

            $table->timestamps(); // ستون‌های created_at و updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
