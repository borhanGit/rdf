<?php

namespace Tests\Unit;

use App\Models\Business;
use App\Models\MoneyTransaction;
use App\Services\MoneyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoneyTransactionDirectionGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_always_refreshes_direction_from_type(): void
    {
        $txn = MoneyTransaction::create([
            'business_id' => Business::forCurrent()->id,
            'type' => MoneyTransaction::TYPE_SALE_PAYMENT,
            'amount' => 50,
            'transaction_date' => now()->toDateString(),
            'direction' => MoneyTransaction::DIRECTION_OUT, // wrong on purpose
        ]);

        $this->assertSame(MoneyTransaction::DIRECTION_IN, $txn->fresh()->direction);
    }

    public function test_all_known_types_have_a_direction(): void
    {
        $service = app(MoneyService::class);

        $in = [
            MoneyTransaction::TYPE_OPENING_CASH,
            MoneyTransaction::TYPE_SALE_PAYMENT,
            MoneyTransaction::TYPE_CUSTOMER_PAYMENT,
            MoneyTransaction::TYPE_OWNER_ADDED_MONEY,
            MoneyTransaction::TYPE_OTHER_CASH_IN,
        ];

        $out = [
            MoneyTransaction::TYPE_SALE_REFUND,
            MoneyTransaction::TYPE_PURCHASE_PAYMENT,
            MoneyTransaction::TYPE_SUPPLIER_PAYMENT,
            MoneyTransaction::TYPE_BUSINESS_EXPENSE,
            MoneyTransaction::TYPE_OWNER_WITHDRAWAL,
            MoneyTransaction::TYPE_OTHER_CASH_OUT,
        ];

        foreach ($in as $type) {
            $txn = $service->record($type, 10);
            $this->assertSame(MoneyTransaction::DIRECTION_IN, $txn->fresh()->direction, $type);
        }

        foreach ($out as $type) {
            $txn = $service->record($type, 10);
            $this->assertSame(MoneyTransaction::DIRECTION_OUT, $txn->fresh()->direction, $type);
        }
    }
}
