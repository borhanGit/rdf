<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\OrderController;
use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Services\MoneyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RefundTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancelling_a_paid_order_records_a_sale_refund(): void
    {
        $money = app(MoneyService::class);
        $money->record(MoneyTransaction::TYPE_OPENING_CASH, 1000, Carbon::yesterday());
        $money->record(MoneyTransaction::TYPE_SALE_PAYMENT, 300);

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

        $request = Request::create('/admin/orders/'.$order->id.'/status', 'POST', ['status' => Order::STATUS_CANCELLED]);
        $request->setLaravelSession($this->app['session']->driver());

        $response = app(OrderController::class)->updateStatus($request, $order->fresh());

        $refund = MoneyTransaction::where('type', MoneyTransaction::TYPE_SALE_REFUND)->first();
        $this->assertNotNull($refund);
        $this->assertSame(300.0, (float) $refund->amount);
        $this->assertSame(MoneyTransaction::DIRECTION_OUT, $refund->direction);
        $this->assertSame($order->id, $refund->reference_id);

        // cash: 1000 + 300 (sale) - 300 (refund) = 1000
        $this->assertSame(1000.0, $money->availableCash());
    }

    public function test_cancelling_an_unpaid_order_writes_no_refund(): void
    {
        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'customer_name' => 'Walk-in Customer',
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_DUE,
            'subtotal' => 200,
            'total' => 200,
            'paid_amount' => 0,
            'due_amount' => 200,
        ]);

        $request = Request::create('/admin/orders/'.$order->id.'/status', 'POST', ['status' => Order::STATUS_CANCELLED]);
        $request->setLaravelSession($this->app['session']->driver());

        app(OrderController::class)->updateStatus($request, $order->fresh());

        $this->assertSame(0, MoneyTransaction::where('type', MoneyTransaction::TYPE_SALE_REFUND)->count());
    }
}
