<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\DashboardController;
use App\Models\Business;
use App\Models\Category;
use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductStock;
use App\Services\MonthlyClosingService;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Business-Rule alignment corrections (owner goal, 2026-08-26):
 *
 * C1 — Purchases are a supplier-ledger event and NEVER touch inventory
 *      (Business Rule §1.5.5).
 * C2 — Estimated Profit = Actual Sale Price (after discount) − Cost Price
 *      (§1.5.2): the order discount must be allocated to lines.
 * C3 — Variant products contribute to stock valuation ONLY via their
 *      variations; parent stock_qty/buying_price are stale for variants
 *      (§1.5.3) and must not double-count.
 */
class BusinessRuleAlignmentTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $overrides = []): Product
    {
        $category = Category::create([
            'name' => 'Align Cat',
            'slug' => 'align-cat-'.uniqid(),
            'is_active' => true,
        ]);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Align Item',
            'slug' => 'align-item-'.uniqid(),
            'price' => 150,
            'sale_price' => 150,
            'buying_price' => 100,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
            'stock_qty' => 10,
        ], $overrides));
    }

    // ── C1: purchases never move stock ────────────────────────────

    public function test_purchase_does_not_change_inventory(): void
    {
        $product = $this->product(); // stock 10

        app(PurchaseService::class)->createFromItems(
            null,
            [['product' => $product, 'product_stock' => null, 'quantity' => 5, 'unit_cost' => 80]],
            200 // pay 200 of 400 → also exercises ledger
        );

        // Inventory untouched — stock is managed manually (§1.5.5).
        $this->assertSame(10.0, (float) $product->fresh()->stock_qty);

        // The supplier-ledger side still works: purchase recorded + cash out.
        $txn = MoneyTransaction::where('type', MoneyTransaction::TYPE_PURCHASE_PAYMENT)->first();
        $this->assertNotNull($txn);
        $this->assertSame(200.0, (float) $txn->amount);
    }

    public function test_variant_purchase_does_not_change_variation_stock(): void
    {
        $product = $this->product(['variant_product' => true]);

        $variation = ProductStock::create([
            'product_id' => $product->id,
            'variant' => '1kg',
            'sku' => 'AL-1KG-'.uniqid(),
            'qty' => 7,
            'buying_price' => 100,
            'effective_price' => 150,
        ]);

        app(PurchaseService::class)->createFromItems(
            null,
            [['product' => $product, 'product_stock' => $variation, 'quantity' => 3, 'unit_cost' => 90]],
            0
        );

        $this->assertSame(7.0, (float) $variation->fresh()->qty);
    }

    // ── C2: profit subtracts the order discount ───────────────────

    private function todayProfit(): float
    {
        $controller = app(DashboardController::class);
        $method = new \ReflectionMethod($controller, 'todayProfit');
        $method->setAccessible(true);

        return $method->invoke($controller);
    }

    private function createPosOrder(float $subtotal, float $discount, float $total): Order
    {
        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'customer_name' => 'Walk-in Customer',
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_CASH,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'paid_amount' => $total,
            'due_amount' => 0,
        ]);

        return $order;
    }

    public function test_profit_subtracts_order_discount_exactly_like_owner_example(): void
    {
        // Owner's example (Business Rule §1.5.2):
        //   Sale 1000, discount 20 → actual 980; cost 800 → profit 180.
        $product = $this->product(['price' => 1000, 'sale_price' => 1000, 'buying_price' => 800]);

        $order = $this->createPosOrder(subtotal: 1000, discount: 20, total: 980);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 1000,
            'quantity' => 1,
            'line_total' => 1000,
            'buying_price' => $product->buying_price,
        ]);

        $this->assertSame(180.0, $this->todayProfit());
    }

    public function test_undiscounted_profit_is_unchanged(): void
    {
        $product = $this->product(['price' => 200, 'sale_price' => 200, 'buying_price' => 150]);

        $order = $this->createPosOrder(subtotal: 200, discount: 0, total: 200);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 200,
            'quantity' => 1,
            'line_total' => 200,
            'buying_price' => $product->buying_price,
        ]);

        $this->assertSame(50.0, $this->todayProfit());
    }

    public function test_discount_is_allocated_proportionally_across_lines(): void
    {
        // Two lines: 600 (cost 300) and 400 (cost 250). Discount 100 on the
        // order → revenue shares 60% / 40% → net revenues 540 / 360.
        // Profit = (540 − 300) + (360 − 250) = 240 + 110 = 350.
        $cheap = $this->product(['name' => 'Cheap', 'slug' => 'cheap-'.uniqid(), 'price' => 600, 'sale_price' => 600, 'buying_price' => 300]);
        $pricey = $this->product(['name' => 'Pricey', 'slug' => 'pricey-'.uniqid(), 'price' => 400, 'sale_price' => 400, 'buying_price' => 250]);

        $order = $this->createPosOrder(subtotal: 1000, discount: 100, total: 900);

        foreach ([[$cheap, 600], [$pricey, 400]] as [$p, $line]) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $p->id,
                'product_name' => $p->name,
                'unit_price' => $line,
                'quantity' => 1,
                'line_total' => $line,
                'buying_price' => $p->buying_price,
            ]);
        }

        $this->assertSame(350.0, $this->todayProfit());
    }

    public function test_fully_comped_order_produces_zero_revenue_not_error(): void
    {
        // subtotal = 0 with a full discount must not divide by zero.
        $product = $this->product(['price' => 500, 'sale_price' => 500, 'buying_price' => 300]);

        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'customer_name' => 'Walk-in Customer',
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_CASH,
            'subtotal' => 0,
            'discount' => 0,
            'total' => 0,
            'paid_amount' => 0,
            'due_amount' => 0,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 500,
            'quantity' => 1,
            'line_total' => 500,
            'buying_price' => $product->buying_price,
        ]);

        // Revenue factor = 1 − 0/NULLIF(0,0) → NULL → line contributes NULL→0
        // for revenue; cost still counts → profit = −300.
        $this->assertSame(-300.0, $this->todayProfit());
    }

    // ── C3: variant valuation ignores parent row ─────────────────

    public function test_stock_valuation_does_not_double_count_variant_products(): void
    {
        // Variant product: parent has STALE stock 4 @ 241 (like real data),
        // variations hold the truth: 2 × 800 = 1600.
        $variantParent = $this->product([
            'variant_product' => true,
            'stock_qty' => 4,
            'buying_price' => 241,
        ]);
        ProductStock::create([
            'product_id' => $variantParent->id,
            'variant' => '1kg',
            'sku' => 'DC-1KG-'.uniqid(),
            'qty' => 2,
            'buying_price' => 800,
            'effective_price' => 1000,
        ]);

        // Simple product: 10 × 100 = 1000.
        $simple = $this->product();

        $service = app(MonthlyClosingService::class);

        // Expected: simple 1000 + variant-via-variations 1600 = 2600.
        // (Old buggy math would add parent 4 × 241 = 964 too.)
        $this->assertSame(2600.0, $service->estimatedStockValue());
        $this->assertSame(2600.0, $service->openingStockValue());

        // Silence unused-variable lint in structured setup.
        unset($simple);
    }
}
