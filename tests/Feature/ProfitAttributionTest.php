<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\DashboardController;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Profit is attributed to the DAY FULLY PAYMENT LANDED (orders.paid_at),
 * not the day the order was placed (created_at):
 *
 *  - a POS due/partial sale books NO profit until it is fully settled,
 *  - collecting the last taka today books the whole profit TODAY,
 *  - a fully-paid POS cash sale books on the sale day as before.
 */
class ProfitAttributionTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(float $buying, float $price, float $stock): Product
    {
        $category = Category::create(['name' => 'PA Cat', 'slug' => 'pa-cat-'.uniqid(), 'is_active' => true]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'PA Widget',
            'slug' => 'pa-widget-'.uniqid(),
            'price' => $price,
            'sale_price' => $price,
            'buying_price' => $buying,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
            'stock_qty' => $stock,
        ]);
    }

    private function posSale(Product $product, float $qty, float $paid): Order
    {
        $item = $product->replicate();
        $item->id = $product->id;
        $item->cart_quantity = $qty;
        $item->cart_variation = null;
        $item->cart_key = $product->id;

        $total = round((float) $product->price * $qty, 2);
        $status = match (true) {
            $paid >= $total && $paid > 0 => Order::PAYMENT_CASH,
            $paid > 0 => Order::PAYMENT_PARTIAL,
            default => Order::PAYMENT_DUE,
        };

        return app(OrderService::class)->createFromCart(
            ['name' => 'Walk-in Customer'],
            collect([$item]),
            [
                'order_type' => Order::TYPE_POS,
                'paid_amount' => $paid,
                'payment_status' => $status,
            ]
        );
    }

    private function todayProfit(): float
    {
        $controller = app(DashboardController::class);
        $method = new ReflectionMethod($controller, 'todayProfit');
        $method->setAccessible(true);

        return (float) $method->invoke($controller);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_pos_due_order_books_no_profit_until_fully_settled(): void
    {
        Carbon::setTestNow('2026-09-10 11:00:00');

        $product = $this->makeProduct(100, 150, 10);
        $order = $this->posSale($product, 2, 0); // 300 total, nothing paid

        $this->assertSame(Order::PAYMENT_DUE, $order->payment_status);
        $this->assertNull($order->paid_at, 'due order is not realized — paid_at must stay null');
        $this->assertSame(0.0, $this->todayProfit(), 'unsettled POS due sale contributes no profit');
    }

    public function test_collecting_due_today_books_profit_on_collection_day_not_order_day(): void
    {
        Carbon::setTestNow('2026-09-09 11:00:00');

        $product = $this->makeProduct(100, 150, 10);
        $order = $this->posSale($product, 2, 0); // placed yesterday, fully due

        $this->assertSame(0.0, $this->todayProfit(), 'yesterday: due sale earns nothing yet');

        Carbon::setTestNow('2026-09-10 11:00:00');
        $admin = User::create([
            'name' => 'PA Admin',
            'email' => 'pa-admin@example.com',
            'password' => 'x',
            'is_admin' => true,
        ]);
        app(OrderService::class)->collectDuePayment($order, 300, null, $admin->id);

        $order->refresh();
        $this->assertSame(Order::PAYMENT_CASH, $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('2026-09-10', $order->paid_at->toDateString(), 'paid_at = the day full payment landed');
        $this->assertSame(100.0, $this->todayProfit(), 'profit (300 − 200 cost) books on collection day');
    }

    public function test_pos_cash_sale_still_counts_on_sale_day(): void
    {
        Carbon::setTestNow('2026-09-10 11:00:00');

        $product = $this->makeProduct(100, 150, 10);
        $order = $this->posSale($product, 2, 300); // fully paid at the till

        $this->assertSame(Order::PAYMENT_CASH, $order->payment_status);
        $this->assertSame('2026-09-10', $order->paid_at->toDateString());
        $this->assertSame(100.0, $this->todayProfit(), 'fully-paid sale earns on the sale day (300 − 200 cost)');
    }
}
