<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class OrderServiceHookTest extends TestCase
{
    use RefreshDatabase;

    private function product(): Product
    {
        $category = Category::create(['name' => 'Hook Cat', 'slug' => 'hook-cat-'.uniqid(), 'is_active' => true]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Hook Product',
            'slug' => 'hook-product-'.uniqid(),
            'price' => 100,
            'sale_price' => 100,
            'buying_price' => 60,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
            'stock_qty' => 10,
        ]);
    }

    private function cartItem(Product $product, float $quantity, float $price): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'unit_type' => $product->unit_type,
            'unit' => $product->unit ?? 'pcs',
            'cart_quantity' => $quantity,
            'cart_variation' => null,
            'effective_price' => $price,
            'buying_price' => $product->buying_price ?? 0,
        ];
    }

    public function test_cash_sale_writes_a_sale_payment_transaction(): void
    {
        $product = $this->product();

        $order = app(OrderService::class)->createFromCart(
            ['name' => 'Walk-in Customer'],
            new Collection([$this->cartItem($product, 2, 100)]),
            ['order_type' => Order::TYPE_POS, 'paid_amount' => 200, 'payment_status' => Order::PAYMENT_CASH],
        );

        $txn = MoneyTransaction::where('type', MoneyTransaction::TYPE_SALE_PAYMENT)->first();
        $this->assertNotNull($txn);
        $this->assertSame(200.0, (float) $txn->amount);
        $this->assertSame(MoneyTransaction::DIRECTION_IN, $txn->direction);
        $this->assertSame($order->id, $txn->reference_id);
    }

    public function test_partial_sale_writes_only_the_paid_amount_to_cash(): void
    {
        $product = $this->product();

        $order = app(OrderService::class)->createFromCart(
            ['name' => 'Walk-in Customer'],
            new Collection([$this->cartItem($product, 2, 100)]),
            ['order_type' => Order::TYPE_POS, 'paid_amount' => 150, 'payment_status' => Order::PAYMENT_PARTIAL],
        );

        $txn = MoneyTransaction::where('type', MoneyTransaction::TYPE_SALE_PAYMENT)->first();
        $this->assertNotNull($txn);
        $this->assertSame(150.0, (float) $txn->amount);
        $this->assertSame(50.0, (float) $order->due_amount);
    }

    public function test_due_sale_records_no_cash_touched(): void
    {
        $product = $this->product();

        app(OrderService::class)->createFromCart(
            ['name' => 'Walk-in Customer'],
            new Collection([$this->cartItem($product, 1, 100)]),
            ['order_type' => Order::TYPE_POS, 'paid_amount' => 0, 'payment_status' => Order::PAYMENT_DUE],
        );

        $this->assertSame(0, MoneyTransaction::where('type', MoneyTransaction::TYPE_SALE_PAYMENT)->count());
    }

    public function test_due_collection_writes_a_customer_payment_transaction(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin-due@test.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        $product = $this->product();

        $order = app(OrderService::class)->createFromCart(
            ['name' => 'Walk-in Customer'],
            new Collection([$this->cartItem($product, 2, 100)]),
            ['order_type' => Order::TYPE_POS, 'paid_amount' => 0, 'payment_status' => Order::PAYMENT_DUE],
        );

        $settled = app(OrderService::class)->collectDuePayment($order, 200, 'collected', $admin->id);

        $this->assertSame(0.0, (float) $settled->due_amount);
        $this->assertSame(Order::PAYMENT_CASH, $settled->payment_status);

        $txn = MoneyTransaction::where('type', MoneyTransaction::TYPE_CUSTOMER_PAYMENT)->first();
        $this->assertNotNull($txn);
        $this->assertSame(200.0, (float) $txn->amount);
        $this->assertSame(MoneyTransaction::DIRECTION_IN, $txn->direction);
        $this->assertSame($order->id, $txn->reference_id);

        // The collector's note must persist on the order payment row so it can
        // be shown back in the order's Payment History (otherwise the note
        // looks lost even though the collection succeeded).
        $payment = OrderPayment::where('order_id', $order->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame(200.0, (float) $payment->amount);
        $this->assertSame('collected', $payment->note);
    }

    public function test_online_prepaid_order_is_fully_paid_but_not_cash(): void
    {
        $product = $this->product();

        // Online gateway (Stripe) sale with no explicit paid_amount — it is paid
        // in full at checkout, so paid_amount must equal total (order shows
        // "Fully Paid" with Due 0). But the money settles via the gateway, not
        // the physical cashbox, so it must NOT write a cash ledger entry.
        $order = app(OrderService::class)->createFromCart(
            ['name' => 'Online Buyer'],
            new Collection([$this->cartItem($product, 2, 100)]),
            ['order_type' => Order::TYPE_ONLINE, 'payment_method' => 'stripe'],
        );

        $this->assertSame(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertSame(200.0, (float) $order->paid_amount);
        $this->assertSame(0.0, (float) $order->due_amount);

        $txn = MoneyTransaction::where('type', MoneyTransaction::TYPE_SALE_PAYMENT)->first();
        $this->assertNull($txn);
    }

    public function test_online_cod_order_stays_unpaid_until_collected(): void
    {
        $product = $this->product();

        $order = app(OrderService::class)->createFromCart(
            ['name' => 'Online Buyer'],
            new Collection([$this->cartItem($product, 2, 100)]),
            ['order_type' => Order::TYPE_ONLINE, 'payment_method' => 'cod'],
        );

        $this->assertSame(Order::PAYMENT_UNPAID, $order->payment_status);
        $this->assertSame(0.0, (float) $order->paid_amount);
        $this->assertSame(200.0, (float) $order->due_amount);
        $this->assertSame(0, MoneyTransaction::where('type', MoneyTransaction::TYPE_SALE_PAYMENT)->count());
    }
}
