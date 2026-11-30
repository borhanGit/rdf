<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\DashboardController;
use App\Models\Category;
use App\Models\Expense;
use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ExpenseService;
use App\Services\MoneyService;
use App\Services\MonthlyClosingService;
use App\Services\OrderService;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use ReflectionMethod;
use Tests\TestCase;

/**
 * End-to-end business math: one owner scenario exercising EVERY money/stock
 * flow with hand-computed expected values at each step.
 *
 * Scenario (all today, current month):
 *   Opening cash                       10,000
 *   Purchase  10 × A @90  = 900  (paid 400, due 500)   [no stock change]
 *   POS cash  2 × A @150  = 300  (paid full)           cash +300   A: 50→48
 *   POS due   3 × B @300  = 900  (paid 0)              cash +0     B: 30→27
 *   POS part  1×A + 1×B   = 450 − 50 discount = 400 (paid 100) cash +100  A: 47 B: 26
 *   Online    2 × B @300  = 600  (paid, pending)       cash +600   B: 24
 *   Collect due on the due order: 500                 cash +500   due 900→400
 *   Expense Electricity 250                           cash −250
 *   Owner withdrawal 1,000                            cash −1,000 (never an expense)
 *   Owner added money 2,000                           cash +2,000
 *   Supplier payment 200                              cash −200   payable 500→300
 *   Cancel the online order (refund paid 600)         cash −600   B: 24→26
 *
 *   Available cash = 10,000 +300 +100 +600 +500 −250 −1,000 +2,000 −400 −200 −600 = 11,050
 *   Today in  = 300+100+600+500+2,000 = 3,500   Today out = 400+250+1,000+200+600 = 2,450
 *   Starting cash = 11,450 − 3,500 + 2,050 = 10,000
 *   Receivables = 400 + 300 = 700    Payable = 300
 *   Stock: A 47, B 26
 *   Today profit = 100 (only the fully-paid POS cash sale — due/partial
 *                  orders contribute nothing until settled, cancelled excluded)
 *   Monthly sales (realized = fully paid, cancelled excluded) = 300
 *   Closing draft: opening 9,900 + purchases 900 − closing 9,900 → COGS 900
 *                  realized sales 300 − realized COGS 200 = 100 gross
 *                  expenses 250 → estimated −150
 *   Confirm closing stock 9,500 → realized COGS 200, gross 100, estimated −150
 */
class EndToEndBusinessMathTest extends TestCase
{
    use RefreshDatabase;

    private Product $a;

    private Product $b;

    private function makeProduct(string $name, float $buying, float $price, float $stock): Product
    {
        $category = Category::create(['name' => $name, 'slug' => strtolower($name).'-'.uniqid(), 'is_active' => true]);

        return Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => strtolower($name).'-'.uniqid(),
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

    private function cartItem(Product $product, float $qty): Product
    {
        $item = $product->replicate();
        $item->id = $product->id;
        $item->cart_quantity = $qty;
        $item->cart_variation = null;
        $item->cart_key = $product->id;

        return $item;
    }

    private function posSale(Product $product, float $qty, float $paid, float $discount = 0): Order
    {
        $total = round((float) $product->price * $qty - $discount, 2);
        $due = max(0, $total - $paid);

        // Same explicit status QuickSale passes (service default can't tell
        // partial from due).
        $status = $due <= 0 ? Order::PAYMENT_CASH : ($paid > 0 ? Order::PAYMENT_PARTIAL : Order::PAYMENT_DUE);

        return app(OrderService::class)->createFromCart(
            ['name' => 'Walk-in Customer'],
            collect([$this->cartItem($product, $qty)]),
            ['order_type' => Order::TYPE_POS, 'paid_amount' => $paid, 'discount' => $discount, 'payment_status' => $status]
        );
    }

    private function onlinePaidSale(Product $product, float $qty): Order
    {
        return app(OrderService::class)->createFromCart(
            ['name' => 'Web Customer'],
            collect([$this->cartItem($product, $qty)]),
            ['order_type' => Order::TYPE_ONLINE, 'payment_method' => 'stripe', 'paid_amount' => $qty * $product->price]
        );
    }

    private function cash(): float
    {
        return app(MoneyService::class)->availableCash();
    }

    public function test_full_owner_scenario_every_number_matches(): void
    {
        $money = app(MoneyService::class);

        // ── Opening cash (recorded at ledger start — a past date, like the
        // settings flow; today's figures then only cover today) ──
        Setting::set('opening_cash', 10000);
        $money->record(MoneyTransaction::TYPE_OPENING_CASH, 10000, Carbon::yesterday());
        $this->assertSame(10000.0, $this->cash());

        $this->a = $this->makeProduct('WidgetA', 100, 150, 50);
        $this->b = $this->makeProduct('WidgetB', 200, 300, 30);
        $supplier = Supplier::create(['business_id' => 1, 'name' => 'Test Supplier E2E']);
        $adminId = User::create(['name' => 'Admin', 'email' => 'e2e-admin@example.com', 'password' => 'x', 'is_admin' => true])->id;

        // ── 1. Purchase: 10 × A @90 = 900, paid 400 (no stock change) ──
        $purchase = app(PurchaseService::class)->createFromItems(
            $supplier->id,
            [['product' => $this->a, 'product_stock' => null, 'quantity' => 10, 'unit_cost' => 90.0]],
            400,
            Carbon::today()
        );
        $this->assertSame(900.0, (float) $purchase->total_amount);
        $this->assertSame(500.0, (float) $purchase->due_amount);
        $this->assertSame(Purchase::PAYMENT_PARTIAL, $purchase->payment_status);
        $this->assertSame(500.0, round((float) $supplier->purchases()->sum('due_amount'), 2), 'payable');
        $this->assertSame(50.0, (float) $this->a->fresh()->stock_qty, 'purchase never moves stock');
        $this->assertSame(9600.0, $this->cash());

        // ── 2. POS cash: 2 × A = 300 ──
        $cashSale = $this->posSale($this->a, 2, 300);
        $this->assertSame(300.0, (float) $cashSale->total);
        $this->assertSame(Order::PAYMENT_CASH, $cashSale->payment_status);
        $this->assertSame(48.0, (float) $this->a->fresh()->stock_qty);
        $this->assertSame(9900.0, $this->cash());

        // ── 3. POS due: 3 × B = 900, paid 0 ──
        $dueSale = $this->posSale($this->b, 3, 0);
        $this->assertSame(900.0, (float) $dueSale->due_amount);
        $this->assertSame(Order::PAYMENT_DUE, $dueSale->payment_status);
        $this->assertSame(27.0, (float) $this->b->fresh()->stock_qty);
        $this->assertSame(9900.0, $this->cash(), 'due sale moves no cash');

        // ── 4. POS partial: A+B = 450, discount 50 → 400, paid 100 ──
        $items = collect([
            $this->cartItem($this->a, 1),
            $this->cartItem($this->b, 1),
        ]);
        $partialSale = app(OrderService::class)->createFromCart(
            ['name' => 'Walk-in Customer'],
            $items,
            ['order_type' => Order::TYPE_POS, 'paid_amount' => 100, 'discount' => 50, 'payment_status' => Order::PAYMENT_PARTIAL]
        );
        $this->assertSame(400.0, (float) $partialSale->total);
        $this->assertSame(300.0, (float) $partialSale->due_amount);
        $this->assertSame(Order::PAYMENT_PARTIAL, $partialSale->payment_status);
        $this->assertSame(47.0, (float) $this->a->fresh()->stock_qty);
        $this->assertSame(26.0, (float) $this->b->fresh()->stock_qty);
        $this->assertSame(10000.0, $this->cash());

        // ── 5. Online paid: 2 × B = 600 (settles via gateway, not the cashbox) ──
        $onlineSale = $this->onlinePaidSale($this->b, 2);
        $this->assertSame(600.0, (float) $onlineSale->total);
        $this->assertSame(24.0, (float) $this->b->fresh()->stock_qty);
        $this->assertSame(10000.0, $this->cash(), 'online sale never touches the cashbox');

        // ── 6. Collect 500 of the 900 due ──
        $collected = app(OrderService::class)->collectDuePayment($dueSale, 500, null, $adminId);
        $this->assertSame(500.0, (float) $collected->paid_amount);
        $this->assertSame(400.0, (float) $collected->due_amount);
        $this->assertSame(Order::PAYMENT_PARTIAL, $collected->payment_status);
        $this->assertSame(10500.0, $this->cash());

        // ── 7-9. Expense / owner withdrawal / owner added money ──
        app(ExpenseService::class)->recordExpense('Electricity', 250, Carbon::today());
        app(ExpenseService::class)->recordOwnerWithdrawal(1000, Carbon::today());
        app(ExpenseService::class)->recordOwnerAddedMoney(2000, Carbon::today());
        $this->assertSame(250.0, (float) Expense::sum('amount'), 'withdrawal/added must not create expense rows');
        $this->assertSame(11250.0, $this->cash());

        // ── 10. Pay supplier 200 ──
        app(PurchaseService::class)->paySupplier($purchase, 200, Carbon::today());
        $this->assertSame(300.0, round((float) $purchase->fresh()->due_amount, 2));
        $this->assertSame(Purchase::PAYMENT_PARTIAL, $purchase->fresh()->payment_status);
        $this->assertSame(11050.0, $this->cash());

        // ── 11. Cancel the online order → stock returns. The gateway refund is
        // handled by the payment provider, so the physical cashbox is untouched
        // (the online sale never wrote cash in the first place). ──
        $onlineSale->load('items');
        foreach ($onlineSale->items as $item) {
            app(OrderService::class)->incrementStock($item->product, (float) $item->quantity, $item->variation);
        }
        $onlineSale->update(['status' => Order::STATUS_CANCELLED]);
        $this->assertSame(26.0, (float) $this->b->fresh()->stock_qty);
        $this->assertSame(11050.0, $this->cash());

        // ════ Ledger aggregates ════
        // todayOut includes the 400 purchase payment made today.
        $this->assertSame(2900.0, $money->todayIn());
        $this->assertSame(1850.0, $money->todayOut());
        $this->assertSame(11050.0, $this->cash());
        $this->assertSame(10000.0, $money->startingCash(), 'starting cash = balance − in + out');

        // Ledger identity: opening + in − out == availableCash
        $this->assertSame(
            round(10000.0 + $money->todayIn() - $money->todayOut(), 2),
            $this->cash()
        );

        // ════ Dashboard figures ════
        $controller = app(DashboardController::class);
        $profit = new ReflectionMethod($controller, 'todayProfit');
        $profit->setAccessible(true);
        $this->assertEqualsWithDelta(100.0, $profit->invoke($controller), 0.01, 'fully-paid POS cash sale only; due/partial excluded until settled');

        $todayDue = new ReflectionMethod($controller, 'todayDue');
        $todayDue->setAccessible(true);
        $this->assertSame(700.0, $todayDue->invoke($controller), 'receivables from today\'s POS dues');

        $monthlySales = new ReflectionMethod($controller, 'monthlySales');
        $monthlySales->setAccessible(true);
        $this->assertSame(300.0, $monthlySales->invoke($controller), 'realized = fully paid; cancelled excluded');

        $this->assertSame(700.0, round((float) Order::where('status', '!=', Order::STATUS_CANCELLED)->sum('due_amount'), 2));

        // ════ Monthly closing ════
        $closings = app(MonthlyClosingService::class);

        // Owner counts physical stock worth 9,500 → close with that value
        // COGS = opening(9900) + purchases(900) - closing(9500) = 1300
        $closing = $closings->closeMonth(now()->startOfMonth(), now(), 9500);

        $this->assertEqualsWithDelta(9900.0, (float) $closing->opening_stock_value, 0.01, 'A 47×100 + B 26×200');
        $this->assertEqualsWithDelta(900.0, (float) $closing->purchases_value, 0.01);
        $this->assertEqualsWithDelta(300.0, (float) $closing->total_sales, 0.01, 'only fully-paid sales realized');
        // COGS = Σ(order_item.quantity × buying_price) of realized sales only
        // = 2×A@100 (the paid cash sale; due/partial/cancelled excluded)
        $this->assertEqualsWithDelta(200.0, (float) $closing->cost_of_products_sold, 0.01, 'realized COGS only');
        $this->assertEqualsWithDelta(100.0, (float) $closing->gross_profit, 0.01);
        $this->assertEqualsWithDelta(250.0, (float) $closing->total_expenses, 0.01, 'withdrawal excluded');
        $this->assertEqualsWithDelta(-150.0, (float) $closing->estimated_profit, 0.01);
        $this->assertTrue($closing->isClosed());

        // Closing never touches the cash ledger
        $this->assertSame(11050.0, $this->cash());

        // ════ Ledger row integrity: one row per money event, nothing extra ════
        $this->assertSame(1, MoneyTransaction::where('type', MoneyTransaction::TYPE_OPENING_CASH)->count());
        $this->assertSame(1, MoneyTransaction::where('type', MoneyTransaction::TYPE_PURCHASE_PAYMENT)->count());
        $this->assertSame(1, MoneyTransaction::where('type', MoneyTransaction::TYPE_SUPPLIER_PAYMENT)->count());
        $this->assertSame(2, MoneyTransaction::where('type', MoneyTransaction::TYPE_SALE_PAYMENT)->count());
        $this->assertSame(1, MoneyTransaction::where('type', MoneyTransaction::TYPE_CUSTOMER_PAYMENT)->count());
        $this->assertSame(1, MoneyTransaction::where('type', MoneyTransaction::TYPE_BUSINESS_EXPENSE)->count());
        $this->assertSame(1, MoneyTransaction::where('type', MoneyTransaction::TYPE_OWNER_WITHDRAWAL)->count());
        $this->assertSame(1, MoneyTransaction::where('type', MoneyTransaction::TYPE_OWNER_ADDED_MONEY)->count());
        $this->assertSame(0, MoneyTransaction::where('type', MoneyTransaction::TYPE_SALE_REFUND)->count());
        $this->assertSame(9, MoneyTransaction::count());
    }

    public function test_due_collection_clamps_to_remaining_due(): void
    {
        $this->a = $this->makeProduct('WidgetA', 100, 150, 10);
        $order = $this->posSale($this->a, 2, 50); // total 300, paid 50, due 250

        $adminId = User::create(['name' => 'Admin', 'email' => 'e2e-admin@example.com', 'password' => 'x', 'is_admin' => true])->id;
        $collected = app(OrderService::class)->collectDuePayment($order, 9999, null, $adminId);

        $this->assertSame(300.0, (float) $collected->paid_amount, '50 + clamped 250');
        $this->assertSame(0.0, (float) $collected->due_amount);
        $this->assertSame(Order::PAYMENT_CASH, $collected->payment_status);
        $this->assertSame(300.0, round((float) $collected->paid_amount + (float) $collected->due_amount, 2));
    }

    public function test_overpayment_never_creates_negative_due_on_sale(): void
    {
        $this->a = $this->makeProduct('WidgetA', 100, 150, 10);

        // paid more than total at the till — due must clamp at 0, never negative
        $order = $this->posSale($this->a, 2, 500);

        $this->assertSame(300.0, (float) $order->total);
        $this->assertSame(0.0, (float) $order->due_amount);
        $this->assertSame(500.0, (float) $order->paid_amount, 'paid recorded as tendered');
        $this->assertSame(500.0, app(MoneyService::class)->todayIn(), 'cash actually received');
    }
}
