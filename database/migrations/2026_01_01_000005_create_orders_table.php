<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->text('shipping_address')->nullable();
            $table->string('delivery_area', 20)->nullable();
            $table->boolean('is_delivery_free')->default(false);
            $table->text('note')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('cod_charge', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('payment_method', 50)->default('cod');
            $table->string('payment_status', 20)->default('unpaid');
            $table->string('status', 20)->default('pending');
            $table->string('source', 20)->default('web');
            $table->string('order_type', 20)->default('online');
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('due_amount', 12, 2)->default(0);
            $table->string('transaction_id', 100)->nullable();
            // `paid_at` = the moment an order became FULLY settled. Profit
            // reports attribute revenue/COGS/profit to this date instead of
            // created_at, so an order placed yesterday but paid today books
            // its profit today.
            $table->timestamp('paid_at')->nullable()->index();
            // Visual "Mark as Collect" flag from the Collections page (✓ in
            // the Order # column) — no payment/cash change is written by it.
            $table->timestamp('courier_collected_at')->nullable();
            $table->string('tracking_code', 100)->nullable();
            $table->timestamp('viewed_at')->nullable();
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'payment_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
