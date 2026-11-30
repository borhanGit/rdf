<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Previous due (customer) / previous payable (supplier): carried-over
 * receivable/payable columns added on adoption.
 *
 * - Balance methods include the carried-over column (§10.1 — a column, never
 *   a money_transactions row, because no cash moved yet).
 * - The SPREAD flows (Collect Cash / Pay Supplier) clear previous first
 *   (oldest debt) and book a ledger row for the absorbed cash (§10.1/§10.3).
 * - The SINGLE-target flows (Record Cash Payment / pay a specific purchase)
 *   keep clearing only their routed target — previous balance untouched.
 */
class PreviousDuePayableTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin-'.uniqid().'@test.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);
    }

    private function customer(float $previousDue = 0): User
    {
        return User::create([
            'name' => 'Previous Due Customer',
            'email' => 'pd-'.uniqid().'@test.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
            'previous_due' => $previousDue,
        ]);
    }

    private function dueOrder(User $customer, float $due, string $createdAt): Order
    {
        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_DUE,
            'subtotal' => $due,
            'total' => $due,
            'paid_amount' => 0,
            'due_amount' => $due,
        ]);

        Order::whereKey($order->id)->update(['created_at' => Carbon::parse($createdAt)]);

        return $order->fresh();
    }

    private function supplier(float $previousPayable = 0): Supplier
    {
        return Supplier::create([
            'business_id' => Business::forCurrent()->id,
            'name' => 'Previous Payable Co',
            'phone' => '01712345678',
            'previous_payable' => $previousPayable,
        ]);
    }

    private function duePurchase(Supplier $supplier, float $due): Purchase
    {
        return app(PurchaseService::class)->createFromItems(
            $supplier->id,
            [['product' => $this->product(), 'product_stock' => null, 'quantity' => 1, 'unit_cost' => $due]],
            0,
        );
    }

    private function product(): Product
    {
        $category = Category::create(['name' => 'PD Cat', 'slug' => 'pd-cat-'.uniqid(), 'is_active' => true]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'PD Item',
            'slug' => 'pd-item-'.uniqid(),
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

    public function test_collect_cash_spreads_previous_due_first_then_orders(): void
    {
        $admin = $this->admin();
        $customer = $this->customer(50);
        $old = $this->dueOrder($customer, 60, '2024-03-10');
        $new = $this->dueOrder($customer, 40, '2024-03-20');

        // Cap comes from dueBalance() = 50 previous + 100 orders = 150.
        $this->assertSame(150.0, $customer->dueBalance());

        $this->actingAs($admin)
            ->post(route('admin.reports.due-orders.collect', $customer->id), ['amount' => 70])
            ->assertSessionHas('success');

        // Oldest debt first: previous 50 cleared fully, 20 flows to the old order.
        $this->assertSame(0.0, (float) $customer->fresh()->previous_due);

        $old = $old->fresh();
        $this->assertSame(20.0, (float) $old->paid_amount);
        $this->assertSame(40.0, (float) $old->due_amount);
        $this->assertSame(Order::PAYMENT_PARTIAL, $old->payment_status);

        // Newer order untouched (only 20 left after previous due).
        $new = $new->fresh();
        $this->assertSame(0.0, (float) $new->paid_amount);
        $this->assertSame(40.0, (float) $new->due_amount);

        // One order_payments row — the previous-due portion has no order.
        $this->assertSame(1, OrderPayment::count());

        // Cash DID move for both portions: 50 (previous) + 20 (order) = 70.
        $txnTotal = MoneyTransaction::where('type', MoneyTransaction::TYPE_CUSTOMER_PAYMENT)->sum('amount');
        $this->assertSame(70.0, (float) $txnTotal);

        $previousRow = MoneyTransaction::where('type', MoneyTransaction::TYPE_CUSTOMER_PAYMENT)
            ->where('reference_type', $customer->getMorphClass())
            ->where('reference_id', $customer->id)
            ->first();
        $this->assertNotNull($previousRow);
        $this->assertSame(50.0, (float) $previousRow->amount);
    }

    public function test_collect_cash_allowed_with_previous_due_only(): void
    {
        $admin = $this->admin();
        $customer = $this->customer(40);

        // Above the cap (previous due only, no orders) — rejected.
        $this->actingAs($admin)
            ->post(route('admin.reports.due-orders.collect', $customer->id), ['amount' => 41])
            ->assertSessionHasErrors(['amount']);

        // Exact cap — succeeds and books the cash (§10.1).
        $this->actingAs($admin)
            ->post(route('admin.reports.due-orders.collect', $customer->id), ['amount' => 40])
            ->assertSessionHas('success');

        $this->assertSame(0.0, (float) $customer->fresh()->dueBalance());

        $row = MoneyTransaction::where('type', MoneyTransaction::TYPE_CUSTOMER_PAYMENT)
            ->where('reference_type', $customer->getMorphClass())
            ->where('reference_id', $customer->id)
            ->first();
        $this->assertNotNull($row);
        $this->assertSame(40.0, (float) $row->amount);
    }

    public function test_single_order_payment_leaves_previous_due_untouched(): void
    {
        $admin = $this->admin();
        $customer = $this->customer(50);
        $order = $this->dueOrder($customer, 100, '2024-03-10');

        $this->actingAs($admin)
            ->post(route('admin.orders.collect-due', $order->id), ['amount' => 100])
            ->assertSessionHas('success');

        // Only the routed order cleared; the carry-over balance stays.
        $this->assertSame(0.0, (float) $order->fresh()->due_amount);
        $this->assertSame(50.0, (float) $customer->fresh()->previous_due);
        $this->assertSame(50.0, $customer->fresh()->dueBalance());
    }

    public function test_supplier_pay_spreads_previous_payable_first_then_purchases(): void
    {
        $admin = $this->admin();
        $supplier = $this->supplier(30);
        $purchase = $this->duePurchase($supplier, 50);

        $this->assertSame(80.0, $supplier->payableBalance());

        $this->actingAs($admin)
            ->post(route('admin.suppliers.pay', $supplier->id), ['amount' => 60])
            ->assertSessionHas('success');

        $this->assertSame(0.0, (float) $supplier->fresh()->previous_payable);

        $purchase = $purchase->fresh();
        $this->assertSame(30.0, (float) $purchase->paid_amount);
        $this->assertSame(20.0, (float) $purchase->due_amount);
        $this->assertSame(Purchase::PAYMENT_PARTIAL, $purchase->payment_status);

        // Cash DID move for both portions: 30 (previous) + 30 (purchase) = 60.
        $txnTotal = MoneyTransaction::where('type', MoneyTransaction::TYPE_SUPPLIER_PAYMENT)->sum('amount');
        $this->assertSame(60.0, (float) $txnTotal);

        $previousRow = MoneyTransaction::where('type', MoneyTransaction::TYPE_SUPPLIER_PAYMENT)
            ->where('reference_type', $supplier->getMorphClass())
            ->where('reference_id', $supplier->id)
            ->first();
        $this->assertNotNull($previousRow);
        $this->assertSame(30.0, (float) $previousRow->amount);
    }

    public function test_supplier_pay_allowed_with_previous_payable_only(): void
    {
        $admin = $this->admin();
        $supplier = $this->supplier(25);

        $this->actingAs($admin)
            ->post(route('admin.suppliers.pay', $supplier->id), ['amount' => 26])
            ->assertSessionHasErrors(['amount']);

        $this->actingAs($admin)
            ->post(route('admin.suppliers.pay', $supplier->id), ['amount' => 25])
            ->assertSessionHas('success');

        $this->assertSame(0.0, $supplier->fresh()->payableBalance());

        $row = MoneyTransaction::where('type', MoneyTransaction::TYPE_SUPPLIER_PAYMENT)
            ->where('reference_type', $supplier->getMorphClass())
            ->where('reference_id', $supplier->id)
            ->first();
        $this->assertNotNull($row);
        $this->assertSame(25.0, (float) $row->amount);
    }

    public function test_single_purchase_payment_leaves_previous_payable_untouched(): void
    {
        $admin = $this->admin();
        $supplier = $this->supplier(30);
        $purchase = $this->duePurchase($supplier, 50);

        $this->actingAs($admin)
            ->post(route('admin.purchases.pay', $purchase->id), ['amount' => 50])
            ->assertSessionHas('success');

        $this->assertSame(Purchase::PAYMENT_PAID, $purchase->fresh()->payment_status);
        $this->assertSame(30.0, (float) $supplier->fresh()->previous_payable);
        $this->assertSame(30.0, $supplier->fresh()->payableBalance());
    }

    public function test_customer_update_saves_and_validates_previous_due(): void
    {
        $admin = $this->admin();
        $customer = $this->customer(0);

        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer->id), [
                'name' => 'Updated Name',
                'phone' => '01799999999',
                'previous_due' => 120,
            ])
            ->assertSessionHas('success');

        $this->assertSame(120.0, (float) $customer->fresh()->previous_due);

        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer->id), [
                'name' => 'Updated Name',
                'phone' => '01799999999',
                'previous_due' => -5,
            ])
            ->assertSessionHasErrors(['previous_due']);

        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer->id), [
                'name' => 'Updated Name',
                'phone' => '01799999999',
                'previous_due' => 1.5,
            ])
            ->assertSessionHasErrors(['previous_due']);
    }

    public function test_supplier_update_saves_and_validates_previous_payable(): void
    {
        $admin = $this->admin();
        $supplier = $this->supplier(0);

        $this->actingAs($admin)
            ->put(route('admin.suppliers.update', $supplier->id), [
                'name' => 'Renamed Supplier',
                'previous_payable' => 75,
            ])
            ->assertSessionHas('success');

        $this->assertSame(75.0, (float) $supplier->fresh()->previous_payable);

        $this->actingAs($admin)
            ->put(route('admin.suppliers.update', $supplier->id), [
                'name' => 'Renamed Supplier',
                'previous_payable' => -1,
            ])
            ->assertSessionHasErrors(['previous_payable']);

        $this->actingAs($admin)
            ->put(route('admin.suppliers.update', $supplier->id), [
                'name' => 'Renamed Supplier',
                'previous_payable' => 2.5,
            ])
            ->assertSessionHasErrors(['previous_payable']);
    }

    public function test_customer_store_saves_previous_due(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.customers.store'), [
                'name' => 'New Due Customer',
                'phone' => '01788888888',
                'previous_due' => 90,
            ])
            ->assertSessionHas('success');

        $this->assertSame(90.0, (float) User::where('phone', '01788888888')->value('previous_due'));

        $this->actingAs($admin)
            ->post(route('admin.customers.store'), [
                'name' => 'Negative Due Customer',
                'phone' => '01788888889',
                'previous_due' => -1,
            ])
            ->assertSessionHasErrors(['previous_due']);
    }

    public function test_supplier_store_saves_previous_payable(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.suppliers.store'), [
                'name' => 'New Payable Co',
                'phone' => '01777777777',
                'previous_payable' => 65,
            ])
            ->assertSessionHas('success');

        $this->assertSame(65.0, (float) Supplier::where('name', 'New Payable Co')->value('previous_payable'));

        $this->actingAs($admin)
            ->post(route('admin.suppliers.store'), [
                'name' => 'Negative Payable Co',
                'previous_payable' => -2,
            ])
            ->assertSessionHasErrors(['previous_payable']);
    }

    public function test_totals_include_previous_balances(): void
    {
        $admin = $this->admin();

        $supplier = $this->supplier(30);
        $this->duePurchase($supplier, 20);

        $this->actingAs($admin)
            ->get(route('admin.suppliers.index'))
            ->assertOk()
            ->assertViewHas('totalPayable', 50.0);

        $customer = $this->customer(40);
        $this->dueOrder($customer, 60, now()->toDateString());

        // Due Customers report row = order dues + previous due (rows only).
        $response = $this->actingAs($admin)->get(route('admin.reports.due'));
        $response->assertOk();

        $rows = collect($response->viewData('rows')->items());
        $row = $rows->firstWhere('id', $customer->id);
        $this->assertNotNull($row);
        $this->assertSame(100.0, (float) $row['total_due']);
    }
}
