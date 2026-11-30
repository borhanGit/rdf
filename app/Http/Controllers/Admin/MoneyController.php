<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExpenseRequest;
use App\Http\Requests\OwnerMoneyRequest;
use App\Models\Business;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Staff;
use App\Services\ExpenseService;
use App\Services\MoneyService;
use App\Services\MonthlyClosingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MoneyController extends Controller
{
    public function __construct(
        protected MoneyService $money,
        protected ExpenseService $expenses,
        protected MonthlyClosingService $closings,
    ) {
        $this->middleware(['permission:view_money'])->only(['index']);
        $this->middleware(['permission:add_money'])->only(['ownerAdd']);
        $this->middleware(['permission:withdraw_money'])->only(['ownerWithdraw']);
        $this->middleware(['permission:add_expense'])->only(['storeExpense']);
    }

    public function index(Request $request)
    {
        $transactions = $this->money->ledger($request)->paginate(20)->withQueryString();

        $transactions->getCollection()->transform(function ($t) {
            if ($t->reference_type === Expense::class && $t->reference) {
                $t->reference->load('staff.user');
            }

            return $t;
        });

        return view('admin.money.index', [
            'transactions' => $transactions,
            'availableCash' => $this->money->availableCash(),
            'todayIn' => $this->money->todayIn(),
            'todayOut' => $this->money->todayOut(),
            'startingCash' => $this->money->startingCash(),
            'openingCash' => $this->money->openingCash(),
            'types' => $this->money->ledgerTypes(),
            'categories' => $this->money->ledgerCategories(),
            'staffList' => Staff::with('user')->get(),
        ]);
    }

    public function ownerAdd(OwnerMoneyRequest $request)
    {
        $validated = $request->validated();

        // §10.9: guard on the date the money actually moves, not today().
        if ($this->closings->isPeriodLocked($this->guardDate($validated['date'] ?? null))) {
            return back()->withErrors(['message' => 'This month is closed. Reopen it to make changes.']);
        }

        $this->expenses->recordOwnerAddedMoney(
            (float) $validated['amount'],
            $validated['date'] ? Carbon::parse($validated['date']) : today(),
            $validated['description'] ?? null
        );

        return back()->with('success', 'Money added to the business.');
    }

    public function ownerWithdraw(OwnerMoneyRequest $request)
    {
        $validated = $request->validated();
        // §10.9: guard on the date the money actually moves, not today().
        if ($this->closings->isPeriodLocked($this->guardDate($validated['date'] ?? null))) {
            return back()->withErrors(['message' => 'This month is closed. Reopen it to make changes.']);
        }

        $this->expenses->recordOwnerWithdrawal(
            (float) $validated['amount'],
            $validated['date'] ? Carbon::parse($validated['date']) : today(),
            $validated['description'] ?? null
        );

        return back()->with('success', 'Owner withdrawal recorded.');
    }

    /**
     * The parsed request date (or today when absent) used for closed-month
     * guards — always the date the money moves, not blindly today().
     */
    private function guardDate(?string $date): Carbon
    {
        return $date ? Carbon::parse($date)->startOfDay() : today();
    }

    public function storeExpense(ExpenseRequest $request)
    {
        $validated = $request->validated();
        $date = $validated['expense_date'] ? Carbon::parse($validated['expense_date']) : today();

        if ($this->closings->isPeriodLocked($date)) {
            return back()->withErrors(['message' => 'This month is closed. Reopen it to make changes.']);
        }

        $category = trim($validated['category']);
        $businessId = Business::forCurrent()->id;

        DB::transaction(function () use ($businessId, $category, $validated, $date) {
            ExpenseCategory::firstOrCreate([
                'business_id' => $businessId,
                'name' => $category,
            ]);

            $this->expenses->recordExpense(
                $category,
                (float) $validated['amount'],
                $date,
                $validated['description'] ?? null,
                $validated['staff_id'] ?? null
            );
        });

        return back()->with('success', 'Expense recorded.');
    }
}
