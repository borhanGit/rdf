<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\MoneyTransaction;
use App\Services\ExpenseService;
use App\Services\MoneyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OwnerWithdrawalExcludedFromExpensesTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_withdrawal_is_not_stored_as_an_expense_row(): void
    {
        $service = app(ExpenseService::class);

        $service->recordExpense('Electricity', 500);
        $service->recordOwnerWithdrawal(200);

        $this->assertSame(1, Expense::count());
        $this->assertSame(500.0, (float) Expense::sum('amount'));

        $withdrawal = MoneyTransaction::where('type', MoneyTransaction::TYPE_OWNER_WITHDRAWAL)->first();
        $this->assertNotNull($withdrawal);
        $this->assertNull($withdrawal->reference_type);
    }

    public function test_withdrawal_reduces_available_cash_but_not_the_expense_figure(): void
    {
        $money = app(MoneyService::class);
        $money->record(MoneyTransaction::TYPE_OPENING_CASH, 1000, Carbon::yesterday());

        $service = app(ExpenseService::class);
        $service->recordExpense('Shop Rent', 300);
        $service->recordOwnerWithdrawal(200);

        $this->assertSame(500.0, $money->availableCash());
        $this->assertSame(500.0, (float) $money->monthOut());
        $this->assertSame(300.0, (float) Expense::sum('amount'));
    }
}
