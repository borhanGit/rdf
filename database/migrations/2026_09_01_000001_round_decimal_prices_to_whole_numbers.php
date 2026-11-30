<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $priceColumns = [
            'products' => ['price', 'sale_price', 'buying_price'],
            'product_stocks' => ['price', 'sale_price', 'buying_price'],
            'orders' => ['subtotal', 'discount', 'shipping_fee', 'cod_charge', 'total', 'paid_amount', 'due_amount'],
            'order_items' => ['unit_price', 'line_total'],
            'order_payments' => ['amount'],
            'purchases' => ['total_amount', 'paid_amount', 'due_amount'],
            'purchase_items' => ['unit_cost'],
            'expenses' => ['amount'],
            'money_transactions' => ['amount'],
            'monthly_closings' => [
                'opening_stock_value', 'purchases_value', 'closing_stock_value',
                'cost_of_products_sold', 'total_sales', 'gross_profit',
                'total_expenses', 'estimated_profit',
            ],
            'staff' => ['salary_amount'],
        ];

        foreach ($priceColumns as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }

                DB::table($table)
                    ->whereRaw("{$column} != ROUND({$column})")
                    ->update([$column => DB::raw("ROUND({$column})")]);
            }
        }
    }

    public function down(): void
    {
        // Data-only migration — rounding is irreversible but harmless to re-run.
    }
};
