<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class OrderPaymentUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function product(): Product
    {
        $category = Category::create(['name' => 'Pay Cat', 'slug' => 'pay-cat-'.uniqid(), 'is_active' => true]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Pay Product',
            'slug' => 'pay-product-'.uniqid(),
            'price' => 100, 'sale_price' => 100, 'buying_price' => 60,
            'variant_product' => false, 'unit_type' => 'count', 'unit' => 'pcs',
            'track_stock' => true, 'stock_qty' => 10,
        ]);
    }

    private function cartItem(Product $product, float $qty, float $price): array
    {
        return [
            'id' => $product->id, 'name' => $product->name, 'unit_type' => $product->unit_type,
            'unit' => 'pcs', 'cart_quantity' => $qty, 'cart_variation' => null, 'effective_price' => $price,
            'buying_price' => $product->buying_price ?? 0,
        ];
    }

    public function test_marking_online_cod_order_paid_syncs_amounts_but_not_cash(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = $this->product();

        // A COD order is created unpaid (paid 0, full due).
        $order = app(OrderService::class)->createFromCart(
            ['name' => 'COD Buyer'],
            new Collection([$this->cartItem($product, 2, 100)]),
            ['order_type' => Order::TYPE_ONLINE, 'payment_method' => 'cod'],
        );

        $this->assertSame(0.0, (float) $order->paid_amount);
        $this->assertSame(200.0, (float) $order->due_amount);

        $this->actingAs($admin)
            ->post(route('admin.orders.update-payment', $order), ['payment_status' => Order::PAYMENT_PAID])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertSame(200.0, (float) $order->paid_amount);
        $this->assertSame(0.0, (float) $order->due_amount);

        // Online (COD) collections settle outside the physical cashbox, so the
        // ledger must stay untouched (business rule: Available Cash = POS only).
        $txn = MoneyTransaction::where('reference_id', $order->id)
            ->where('type', MoneyTransaction::TYPE_CUSTOMER_PAYMENT)
            ->first();
        $this->assertNull($txn);
    }

    public function test_marking_pos_order_paid_records_cash(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = $this->product();

        $order = app(OrderService::class)->createFromCart(
            ['name' => 'POS Buyer'],
            new Collection([$this->cartItem($product, 2, 100)]),
            ['order_type' => Order::TYPE_POS, 'payment_method' => 'cash'],
        );

        $this->assertSame(0.0, (float) $order->paid_amount);
        $this->assertSame(200.0, (float) $order->due_amount);

        $this->actingAs($admin)
            ->post(route('admin.orders.update-payment', $order), ['payment_status' => Order::PAYMENT_PAID])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(200.0, (float) $order->paid_amount);
        $this->assertSame(0.0, (float) $order->due_amount);

        // A POS collection is physical cash and must hit the ledger (§10.5).
        $txn = MoneyTransaction::where('reference_id', $order->id)
            ->where('type', MoneyTransaction::TYPE_CUSTOMER_PAYMENT)
            ->first();
        $this->assertNotNull($txn);
        $this->assertSame(200.0, (float) $txn->amount);
    }
}
