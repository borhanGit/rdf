<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku')->unique()->nullable();
            $table->string('barcode', 13)->nullable()->unique();
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('sale_price', 12, 2)->nullable();
            $table->decimal('buying_price', 12, 2)->default(0);
            $table->string('unit_type', 20)->default('count');
            $table->string('unit', 10)->default('pcs');
            $table->decimal('stock_qty', 12, 3)->default(0);
            $table->decimal('opening_stock_qty', 12, 3)->nullable();
            $table->decimal('low_stock_threshold', 12, 3)->default(5);
            $table->boolean('needs_restock')->default(false);
            $table->boolean('track_stock')->default(true);

            $table->boolean('variant_product')->default(false);
            $table->json('attributes')->nullable();
            $table->json('choice_options')->nullable();
            $table->json('colors')->nullable();

            $table->boolean('todays_deal')->default(false);
            $table->integer('num_of_sale')->default(0);
            $table->boolean('is_active')->default(true);
            // online = true → sold on storefront + Quick Sell; false → Quick Sell only
            $table->boolean('online')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'online', 'num_of_sale'], 'idx_products_best');
            $table->index(['is_active', 'online', 'created_at'], 'idx_products_new');
            $table->index(['category_id', 'is_active', 'online', 'created_at'], 'idx_products_cat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
