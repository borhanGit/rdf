<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\Expense;
use App\Models\MonthlyClosing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Services\MonthlyClosingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MonthlyClosingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_close_month_computes_profit_for_first_month(): void
    {
        $category = Category::create(['name' => 'Closing Cat', 'slug' => 'closing-cat-'.uniqid(), 'is_active' => true]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Closing Item',
            'slug' => 'closing-item-'.uniqid(),
            'price' => 100,
            'sale_price' => 100,
            'buying_price' => 60,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
            'stock_qty' => 0,
        ]);

        $start = Carbon::parse('2024-03-01');
        $end = Carbon::parse('2024-03-31');

        // Sales: 3 × 100 = 300
        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'customer_name' => 'Walk-in Customer',
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_CASH,
            'subtotal' => 300,
            'total' => 300,
            'paid_amount' => 300,
            'due_amount' => 0,
        ]);

        Order::whereKey($order->id)->update(['created_at' => Carbon::parse('2024-03-10'), 'paid_at' => Carbon::parse('2024-03-10')]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 100,
            'quantity' => 3,
            'line_total' => 300,
            'buying_price' => $product->buying_price,
        ]);

        // Purchase: bought 10 @ 60 = 600 total
        Purchase::create([
            'business_id' => Business::forCurrent()->id,
            'purchase_number' => 'P-001',
            'total_amount' => 600,
            'paid_amount' => 0,
            'due_amount' => 600,
            'payment_status' => Purchase::PAYMENT_UNPAID,
            'purchase_date' => Carbon::parse('2024-03-05'),
        ]);

        Expense::create([
            'business_id' => Business::forCurrent()->id,
            'category' => 'Electricity',
            'amount' => 80,
            'expense_date' => Carbon::parse('2024-03-15'),
        ]);

        // Closing stock value: 0 (opening) + 600 (purchases) - COGS formula
        // With closing_stock = 360 (6 units × 60 each remaining)
        $closing = app(MonthlyClosingService::class)->closeMonth($start, $end, 360);

        $this->assertSame(0.0, (float) $closing->opening_stock_value);
        $this->assertSame(600.0, (float) $closing->purchases_value);
        $this->assertSame(300.0, (float) $closing->total_sales);
        $this->assertSame(80.0, (float) $closing->total_expenses);
        // COGS = Σ(order_item.quantity × buying_price) = 3 × 60 = 180
        $this->assertSame(180.0, (float) $closing->cost_of_products_sold);
        // gross_profit = sales(300) - cogs(180) = 120
        $this->assertSame(120.0, (float) $closing->gross_profit);
        // estimated_profit = gross_profit(120) - expenses(80) = 40
        $this->assertSame(40.0, (float) $closing->estimated_profit);
        $this->assertSame(MonthlyClosing::STATUS_CLOSED, $closing->status);
        $this->assertNotNull($closing->closed_at);
    }

    public function test_per_product_opening_stock_seeds_first_month_opening_value(): void
    {
        $category = Category::create(['name' => 'OS Cat', 'slug' => 'os-cat-'.uniqid(), 'is_active' => true]);

        // Regular products: 100 × 10 = 1000, 50 × 20 = 1000.
        Product::create([
            'category_id' => $category->id,
            'name' => 'OS A', 'slug' => 'os-a-'.uniqid(),
            'price' => 100, 'sale_price' => 100, 'buying_price' => 10,
            'variant_product' => false, 'unit_type' => 'count', 'unit' => 'pcs',
            'track_stock' => true, 'stock_qty' => 0, 'opening_stock_qty' => 100,
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'OS B', 'slug' => 'os-b-'.uniqid(),
            'price' => 100, 'sale_price' => 100, 'buying_price' => 20,
            'variant_product' => false, 'unit_type' => 'count', 'unit' => 'pcs',
            'track_stock' => true, 'stock_qty' => 0, 'opening_stock_qty' => 50,
        ]);

        // Variable product: one variation with 10 × 5 = 50.
        $parent = Product::create([
            'category_id' => $category->id,
            'name' => 'OS V', 'slug' => 'os-v-'.uniqid(),
            'price' => 100, 'sale_price' => 100, 'buying_price' => 999,
            'variant_product' => true, 'unit_type' => 'count', 'unit' => 'pcs',
            'track_stock' => true, 'stock_qty' => 0,
        ]);
        ProductStock::create([
            'product_id' => $parent->id, 'variant' => 'Red', 'sku' => 'v1',
            'price' => 100, 'sale_price' => 100, 'buying_price' => 5,
            'qty' => 0, 'opening_stock_qty' => 10,
        ]);

        // Total opening stock value = 1000 + 1000 + 50 = 2050.
        // Closing with closing_stock = 2050 (same as opening → COGS = 0)
        $closing = app(MonthlyClosingService::class)->closeMonth(
            Carbon::parse('2024-03-01'),
            Carbon::parse('2024-03-31'),
            2050.0
        );

        $this->assertSame(2050.0, (float) $closing->opening_stock_value);
        // COGS = opening(2050) + purchases(0) - closing(2050) = 0
        $this->assertSame(0.0, (float) $closing->cost_of_products_sold);
        $this->assertSame(0.0, (float) $closing->estimated_profit);
    }

    public function test_first_month_falls_back_to_live_stock_when_no_opening_set(): void
    {
        $category = Category::create(['name' => 'OS Cat', 'slug' => 'os-cat-'.uniqid(), 'is_active' => true]);

        // No opening_stock_qty set → falls back to current stock_qty.
        Product::create([
            'category_id' => $category->id,
            'name' => 'OS Item', 'slug' => 'os-item-'.uniqid(),
            'price' => 100, 'sale_price' => 100, 'buying_price' => 50,
            'variant_product' => false, 'unit_type' => 'count', 'unit' => 'pcs',
            'track_stock' => true, 'stock_qty' => 10, // 10 × 50 = 500
        ]);

        $closing = app(MonthlyClosingService::class)->closeMonth(
            Carbon::parse('2024-04-01'),
            Carbon::parse('2024-04-30'),
            500.0 // closing = opening → COGS = 0
        );

        $this->assertSame(500.0, (float) $closing->opening_stock_value);
    }

    public function test_close_month_throws_if_already_closed(): void
    {
        $service = app(MonthlyClosingService::class);

        $service->closeMonth(Carbon::parse('2024-03-01'), Carbon::parse('2024-03-31'), 0);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('already closed');

        $service->closeMonth(Carbon::parse('2024-03-01'), Carbon::parse('2024-03-31'), 0);
    }

    public function test_is_period_locked_after_close(): void
    {
        $service = app(MonthlyClosingService::class);

        $service->closeMonth(Carbon::parse('2024-03-01'), Carbon::parse('2024-03-31'), 0);

        $this->assertTrue($service->isPeriodLocked(Carbon::parse('2024-03-15')));
        $this->assertTrue($service->isPeriodLocked(Carbon::parse('2024-03-01')));
        $this->assertTrue($service->isPeriodLocked(Carbon::parse('2024-03-31')));
        $this->assertFalse($service->isPeriodLocked(Carbon::parse('2024-02-28')));
        $this->assertFalse($service->isPeriodLocked(Carbon::parse('2024-04-01')));
    }

    public function test_openin_for_month_uses_previous_closing_stock(): void
    {
        $service = app(MonthlyClosingService::class);

        // Close March with closing_stock = 8000
        $service->closeMonth(Carbon::parse('2024-03-01'), Carbon::parse('2024-03-31'), 8000);

        // April's opening should be March's closing (8000), not onboarding value
        $opening = $service->openinForMonth(Carbon::parse('2024-04-01'));
        $this->assertSame(8000.0, $opening);
    }

    public function test_next_month_to_close_returns_earliest_unclosed_month(): void
    {
        $service = app(MonthlyClosingService::class);

        $category = Category::create(['name' => 'NCat', 'slug' => 'ncat-'.uniqid(), 'is_active' => true]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'NItem', 'slug' => 'nitem-'.uniqid(),
            'price' => 100, 'sale_price' => 100, 'buying_price' => 50,
            'variant_product' => false, 'unit_type' => 'count', 'unit' => 'pcs',
            'track_stock' => true, 'stock_qty' => 10,
        ]);
        $order = Order::create([
            'order_number' => 'ORD-NEXT-TEST-1',
            'customer_name' => 'Test Customer',
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_CASH,
            'subtotal' => 100, 'total' => 100,
            'paid_amount' => 100, 'due_amount' => 0,
        ]);
        Order::whereKey($order->id)->update(['created_at' => Carbon::create(2026, 6, 10), 'paid_at' => Carbon::create(2026, 6, 10)]);

        $next = $service->nextMonthToClose();
        $this->assertNotNull($next, 'Should find a finished month to close');
        $this->assertEquals('2026-06-01', $next['start']->toDateString());

        $service->closeMonth($next['start'], $next['end'], 0);

        $next2 = $service->nextMonthToClose();
        if ($next2) {
            $this->assertTrue($next2['start']->gt($next['start']));
        }
    }

    public function test_next_month_to_close_skips_closed_months(): void
    {
        $service = app(MonthlyClosingService::class);

        $category = Category::create(['name' => 'SCat', 'slug' => 'scat-'.uniqid(), 'is_active' => true]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'SItem', 'slug' => 'sitem-'.uniqid(),
            'price' => 100, 'sale_price' => 100, 'buying_price' => 50,
            'variant_product' => false, 'unit_type' => 'count', 'unit' => 'pcs',
            'track_stock' => true, 'stock_qty' => 10,
        ]);
        $order = Order::create([
            'order_number' => 'ORD-SKIP-TEST-1',
            'customer_name' => 'Test Customer',
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_CASH,
            'subtotal' => 100, 'total' => 100,
            'paid_amount' => 100, 'due_amount' => 0,
        ]);
        Order::whereKey($order->id)->update(['created_at' => Carbon::create(2026, 4, 10), 'paid_at' => Carbon::create(2026, 4, 10)]);

        $first = $service->nextMonthToClose();
        $this->assertNotNull($first);
        $this->assertEquals('2026-04-01', $first['start']->toDateString());
        $service->closeMonth($first['start'], $first['end'], 0);

        $second = $service->nextMonthToClose();
        $this->assertNotNull($second);
        $this->assertEquals('2026-05-01', $second['start']->toDateString());
        $service->closeMonth($second['start'], $second['end'], 0);

        $next = $service->nextMonthToClose();
        $this->assertNotNull($next);
        $this->assertEquals('2026-06-01', $next['start']->toDateString());
    }
}
