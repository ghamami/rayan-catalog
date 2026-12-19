<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 60)->nullable();
            $table->string('unit', 30)->default('عدد');
            $table->boolean('is_active')->default(true);
            $table->string('thumb_path')->nullable();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('address', 500)->nullable();
            $table->text('note')->nullable();
            $table->decimal('opening_balance', 15, 0)->default(0);
            $table->string('search_text', 600)->default('');
            $table->timestamps();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('discount', 15, 0)->default(0);
            $table->decimal('paid_amount', 15, 0)->default(0);
            $table->decimal('pending_amount', 15, 0)->default(0);
            $table->text('note')->nullable();
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 15, 0);
            $table->date('paid_on');
            $table->string('method', 20)->default('cash');
            $table->boolean('is_cleared')->default(true);
            $table->date('due_on')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('price_batches', function (Blueprint $table) {
            $table->id();
            $table->string('description');
            $table->json('changes');
            $table->timestamp('undone_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // برگشت دادن این ارتقا باعث از بین رفتن داده می‌شود؛ از پشتیبان دیتابیس استفاده کنید.
    }
};
