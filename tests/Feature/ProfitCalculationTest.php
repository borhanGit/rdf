<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\DashboardController;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class ProfitCalculationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A POS order line for a VARIANT product must use the variation's own
     * buying price from product_stocks — never the parent product's.
     *
     * Regression: the line previously had variation_id = NULL, so profit fell
     * back to products.buying_price (800) → 650 − 800 = −150 instead of
     * 650 − 550 = 100. (Phase 2 §2.3)
     */
    public function test_today_profit_uses_variant_buying_price_from_product_stocks(): void
    {
        $category = Category::create(['name' => 'Honey', 'slug' => 'honey', 'is_active' => true]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'কালোজিরা ফুলের মধু',
            'slug' => 'kalojira-honey',
            'price' => 1000,
            'sale_price' => 950,
            'buying_price' => 800, // parent cost — must NOT be used for variants
            'variant_product' => true,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
        ]);

        $bigJar = ProductStock::create([
            'product_id' => $product->id,
            'variant' => '1Kg',
            'price' => 1000,
            'sale_price' => 920,
            'buying_price' => 750,
            'qty' => 4,
        ]);

        $smallJar = ProductStock::create([
            'product_id' => $product->id,
            'variant' => '0.5kg',
            'price' => 700,
            'sale_price' => 650,
            'buying_price' => 550,
            'qty' => 2,
        ]);

        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'customer_name' => 'Walk-in Customer',
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_CASH,
            'subtotal' => 650,
            'total' => 650,
            'paid_amount' => 650,
            'due_amount' => 0,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variation_id' => $smallJar->id, // 0.5kg jar
            'product_name' => $product->name,
            'variant' => '0.5kg',
            'unit_price' => 650,
            'quantity' => 1,
            'line_total' => 650,
            'buying_price' => $smallJar->buying_price,
        ]);

        $this->assertEquals(100, $this->todayProfit());
        $this->assertNotEquals(-150, $this->todayProfit());
    }

    /**
     * A NON-variant order line keeps using products.buying_price.
     */
    public function test_today_profit_uses_parent_buying_price_for_non_variant(): void
    {
        $category = Category::create(['name' => 'Oil', 'slug' => 'oil', 'is_active' => true]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Soyabin Oil',
            'slug' => 'soyabin-oil',
            'price' => 220,
            'sale_price' => 200,
            'buying_price' => 150,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
        ]);

        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'customer_name' => 'Walk-in Customer',
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_CASH,
            'subtotal' => 200,
            'total' => 200,
            'paid_amount' => 200,
            'due_amount' => 0,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 200,
            'quantity' => 1,
            'line_total' => 200,
            'buying_price' => $product->buying_price,
        ]);

        $this->assertEquals(50, $this->todayProfit());
    }

    protected function todayProfit(): float
    {
        $method = new ReflectionMethod(DashboardController::class, 'todayProfit');

        return $method->invoke(app(DashboardController::class));
    }
}
