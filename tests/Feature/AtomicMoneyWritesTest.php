<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\User;
use App\Services\MoneyService;
use App\Services\OrderService;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * §10.3 regression: a failure anywhere inside a multi-table money write must
 * roll back the WHOLE operation — no partial purchase rows, no partial
 * payments, no half-applied stock.
 */
class AtomicMoneyWritesTest extends TestCase
{
    use RefreshDatabase;

    private function product(): Product
    {
        $category = Category::create([
            'name' => 'Atomic Cat',
            'slug' => 'atomic-cat-'.uniqid(),
            'is_active' => true,
        ]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Atomic Item',
            'slug' => 'atomic-item-'.uniqid(),
            'price' => 150,
            'sale_price' => 150,
            'buying_price' => 100,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
            'stock_qty' => 10,
        ]);
    }

    public function test_ledger_failure_rolls_back_entire_purchase(): void
    {
        $product = $this->product();

        // Force the ledger write (the last step of createFromItems) to explode.
        $mock = \Mockery::mock(MoneyService::class);
        $mock->shouldReceive('record')
            ->andThrow(new \RuntimeException('ledger exploded'));
        $this->app->instance(MoneyService::class, $mock);

        try {
            app(PurchaseService::class)->createFromItems(
                null,
                [['product' => $product, 'product_stock' => null, 'quantity' => 5, 'unit_cost' => 100]],
                500, // paid > 0 so the ledger write is attempted
            );
            $this->fail('Expected RuntimeException to bubble out of the transaction.');
        } catch (\RuntimeException $e) {
            $this->assertSame('ledger exploded', $e->getMessage());
        }

        // NOTHING may have been written: no purchase, no items, no stock change.
        $this->assertSame(0, Purchase::count());
        $this->assertSame(0, PurchaseItem::count());
        $this->assertSame(
            0,
            MoneyTransaction::where('type', MoneyTransaction::TYPE_PURCHASE_PAYMENT)->count()
        );
        $this->assertSame(10.0, (float) $product->fresh()->stock_qty);
    }

    /**
     * Phase 4 guarantee: Hook B runs inside the same DB transaction as the
     * collection — a ledger failure throws and rolls back EVERYTHING
     * (no order_payments row, no order update, no ledger row).
     */
    public function test_ledger_failure_rolls_back_due_collection(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'atomic-admin@test.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'customer_name' => 'Due Customer',
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_DUE,
            'subtotal' => 100,
            'total' => 100,
            'paid_amount' => 0,
            'due_amount' => 100,
        ]);

        $mock = \Mockery::mock(MoneyService::class);
        $mock->shouldReceive('record')
            ->andThrow(new \RuntimeException('ledger exploded'));
        $this->app->instance(MoneyService::class, $mock);

        try {
            app(OrderService::class)->collectDuePayment($order, 40, null, $admin->id);
            $this->fail('Expected RuntimeException to bubble out of the transaction.');
        } catch (\RuntimeException $e) {
            $this->assertSame('ledger exploded', $e->getMessage());
        }

        // ZERO partial rows: no payment record, order untouched, no ledger row.
        $this->assertSame(0, OrderPayment::where('order_id', $order->id)->count());
        $this->assertSame(0.0, (float) $order->fresh()->paid_amount);
        $this->assertSame(100.0, (float) $order->fresh()->due_amount);
        $this->assertSame(
            0,
            MoneyTransaction::where('type', MoneyTransaction::TYPE_CUSTOMER_PAYMENT)->count()
        );
    }

    /**
     * Phase 4 guarantee: Hook A runs inside the same DB transaction as the
     * sale — a ledger failure rolls back the whole order (no order row, no
     * items, no stock decrement, no num_of_sale bump).
     */
    public function test_ledger_failure_rolls_back_entire_sale(): void
    {
        $product = $this->product();

        $mock = \Mockery::mock(MoneyService::class);
        $mock->shouldReceive('record')
            ->andThrow(new \RuntimeException('ledger exploded'));
        $this->app->instance(MoneyService::class, $mock);

        try {
            // Same shape QuickSaleController::buildCartItems produces:
            // a Product model with dynamic cart_* attributes.
            $cartItem = $product;
            $cartItem->cart_quantity = 2;
            $cartItem->cart_variation = null;
            $cartItem->effective_price = 150.0;
            $cartItem->cart_key = (string) $product->id;

            app(OrderService::class)->createFromCart(
                ['name' => 'Walk-in Customer'],
                collect([$cartItem]),
                [
                    'order_type' => Order::TYPE_POS,
                    'payment_method' => 'cash',
                    'payment_status' => Order::PAYMENT_CASH,
                    'paid_amount' => 300.0,
                    'source' => 'admin',
                ]
            );
            $this->fail('Expected RuntimeException to bubble out of the transaction.');
        } catch (\RuntimeException $e) {
            $this->assertSame('ledger exploded', $e->getMessage());
        }

        // ZERO partial writes anywhere.
        $this->assertSame(0, Order::count());
        $this->assertSame(0, OrderItem::count());
        $this->assertSame(
            0,
            MoneyTransaction::where('type', MoneyTransaction::TYPE_SALE_PAYMENT)->count()
        );
        $this->assertSame(10.0, (float) $product->fresh()->stock_qty);
        $this->assertSame(0, (int) $product->fresh()->num_of_sale);
    }
}
