<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_closings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('opening_stock_value', 12, 2)->default(0);
            $table->decimal('purchases_value', 12, 2)->default(0);
            $table->decimal('closing_stock_value', 12, 2)->default(0);
            $table->decimal('cost_of_products_sold', 12, 2)->default(0);
            $table->decimal('total_sales', 12, 2)->default(0);
            $table->decimal('gross_profit', 12, 2)->default(0);
            $table->decimal('total_expenses', 12, 2)->default(0);
            $table->decimal('estimated_profit', 12, 2)->default(0);
            $table->decimal('customer_due', 12, 2)->default(0);
            $table->decimal('supplier_payable', 12, 2)->default(0);
            $table->decimal('closing_cash', 12, 2)->default(0);
            $table->string('status', 10)->default('draft');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['period_start', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_closings');
    }
};
