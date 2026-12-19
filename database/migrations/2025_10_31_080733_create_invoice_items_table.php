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
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();

            // ستون کلیدی برای اتصال به جدول فاکتورها
            // اگر فاکتور حذف شد، اقلام آن هم حذف شوند (onDelete cascade)
            $table->foreignId('invoice_id')->constrained()->onDelete('cascade');

            // ستون‌های ثابتی که گفتی
            $table->string('description'); // شرح محصول
            $table->integer('quantity'); // تعداد
            $table->decimal('unit_price', 15, 2); // قیمت واحد

            // ستون کلیدی برای ستون‌های داینامیک (مثل رنگ، وزن و...)
            $table->json('custom_fields')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
