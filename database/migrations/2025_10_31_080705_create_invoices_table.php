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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name'); // نام مشتری
            $table->date('invoice_date'); // تاریخ فاکتور
            $table->decimal('total_amount', 15, 2); // مبلغ نهایی فاکتور

            // درصد مالیاتی که روی فاکتور اعمال شده
            $table->decimal('vat_percent', 5, 2)->default(0);

            // ستون وضعیت با سه حالت مشخص شما
            $table->enum('status', ['unpaid', 'paid', 'pending'])->default('unpaid');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
