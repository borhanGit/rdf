<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Expense;
use App\Models\MoneyTransaction;
use Illuminate\Support\Carbon;

class ExpenseService
{
    public function __construct(protected MoneyService $money) {}

    public function recordExpense(string $category, float $amount, ?Carbon $date = null, ?string $description = null, ?int $staffId = null): Expense
    {
        $expense = Expense::create([
            'business_id' => Business::forCurrent()->id,
            'category' => $category,
            'amount' => round($amount, 0),
            'expense_date' => $date?->toDateString() ?? today()->toDateString(),
            'description' => $description,
            'staff_id' => $staffId,
        ]);

        $this->money->record(
            MoneyTransaction::TYPE_BUSINESS_EXPENSE,
            $amount,
            $date,
            $expense,
            $description ?? "$category expense"
        );

        return $expense;
    }

    /**
     * Owner withdrawals are tracked only as money_transactions — no Expense
     * row — so they can structurally never leak into a month's total expenses.
     */
    public function recordOwnerWithdrawal(float $amount, ?Carbon $date = null, ?string $description = null): MoneyTransaction
    {
        return $this->money->record(
            MoneyTransaction::TYPE_OWNER_WITHDRAWAL,
            $amount,
            $date,
            null,
            $description ?? 'Owner withdrawal'
        );
    }

    public function recordOwnerAddedMoney(float $amount, ?Carbon $date = null, ?string $description = null): MoneyTransaction
    {
        return $this->money->record(
            MoneyTransaction::TYPE_OWNER_ADDED_MONEY,
            $amount,
            $date,
            null,
            $description ?? 'Owner added money'
        );
    }
}
