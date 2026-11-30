<?php

namespace Tests\Unit\Services;

use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Models\Setting;
use App\Services\MoneyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MoneyServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('opening_cash', 1000);
    }

    public function test_record_creates_transaction_with_derived_direction(): void
    {
        $service = app(MoneyService::class);

        $in = $service->record(MoneyTransaction::TYPE_SALE_PAYMENT, 250);
        $out = $service->record(MoneyTransaction::TYPE_BUSINESS_EXPENSE, 75);

        $this->assertSame(MoneyTransaction::DIRECTION_IN, $in->fresh()->direction);
        $this->assertSame(MoneyTransaction::DIRECTION_OUT, $out->fresh()->direction);
    }

    public function test_available_cash_is_net_of_in_and_out(): void
    {
        $service = app(MoneyService::class);

        $service->record(MoneyTransaction::TYPE_OPENING_CASH, 1000); // +1000
        $service->record(MoneyTransaction::TYPE_SALE_PAYMENT, 500);   // +500
        $service->record(MoneyTransaction::TYPE_PURCHASE_PAYMENT, 300); // -300
        $service->record(MoneyTransaction::TYPE_OWNER_WITHDRAWAL, 120); // -120

        $this->assertSame(1080.0, $service->availableCash());
    }

    public function test_owner_withdrawal_never_leaks_into_expense_total(): void
    {
        $service = app(MoneyService::class);

        $service->record(MoneyTransaction::TYPE_BUSINESS_EXPENSE, 500);
        $service->record(MoneyTransaction::TYPE_OWNER_WITHDRAWAL, 120);

        $this->assertSame(500.0, (float) MoneyTransaction::cashOut()
            ->where('type', MoneyTransaction::TYPE_BUSINESS_EXPENSE)
            ->sum('amount'));
        $this->assertSame(120.0, (float) MoneyTransaction::cashOut()
            ->where('type', MoneyTransaction::TYPE_OWNER_WITHDRAWAL)
            ->sum('amount'));
    }

    public function test_starting_cash_excludes_today_so_far(): void
    {
        $service = app(MoneyService::class);

        $service->record(MoneyTransaction::TYPE_OPENING_CASH, 1000, Carbon::yesterday());
        $service->record(MoneyTransaction::TYPE_SALE_PAYMENT, 100); // today, +100
        $service->record(MoneyTransaction::TYPE_SALE_REFUND, 25);   // today, -25

        // 1000 (yesterday) + 100 - 25 = 1075 available right now
        $this->assertSame(1075.0, $service->availableCash());

        // Starting cash = available - todayIn + todayOut = 1075 - 100 + 25 = 1000
        $this->assertSame(1000.0, $service->startingCash());
    }

    public function test_record_refund_creates_sale_refund_tied_to_order(): void
    {
        $order = Order::create([
            'order_number' => 'ORD-TEST-1',
            'customer_name' => 'Walk-in Customer',
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_CASH,
            'subtotal' => 200,
            'total' => 200,
            'paid_amount' => 200,
            'due_amount' => 0,
        ]);

        $txn = app(MoneyService::class)->recordRefund($order, 200);

        $this->assertSame(MoneyTransaction::TYPE_SALE_REFUND, $txn->type);
        $this->assertSame(MoneyTransaction::DIRECTION_OUT, $txn->fresh()->direction);
        $this->assertSame($order->id, $txn->reference_id);
        $this->assertSame(200.0, (float) $txn->amount);
    }
}
