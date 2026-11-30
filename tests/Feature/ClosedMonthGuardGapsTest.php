<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\MonthlyClosingService;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * §10.9 regression: every money-mutating endpoint must guard on the PARSED
 * REQUEST DATE (the date money moves), never blindly today().
 */
class ClosedMonthGuardGapsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'guard-admin@test.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);
    }

    private function closeMarch2024(): void
    {
        $service = app(MonthlyClosingService::class);
        $service->closeMonth(Carbon::parse('2024-03-01'), Carbon::parse('2024-03-31'), 0);
    }

    public function test_owner_add_with_date_in_closed_month_is_rejected(): void
    {
        $admin = $this->admin();
        $this->closeMarch2024();

        $response = $this->actingAs($admin)
            ->post(route('admin.money.owner-add'), [
                'amount' => 500,
                'date' => '2024-03-15',
            ]);

        $response->assertSessionHasErrors(['message' => 'This month is closed. Reopen it to make changes.']);
        $this->assertSame(
            0,
            MoneyTransaction::where('type', MoneyTransaction::TYPE_OWNER_ADDED_MONEY)->count()
        );
    }

    public function test_owner_add_with_open_date_still_works(): void
    {
        $admin = $this->admin();
        $this->closeMarch2024();

        $this->actingAs($admin)
            ->post(route('admin.money.owner-add'), [
                'amount' => 500,
                'date' => '2026-08-10',
            ]);

        $this->assertSame(
            1,
            MoneyTransaction::where('type', MoneyTransaction::TYPE_OWNER_ADDED_MONEY)->count()
        );
    }

    public function test_owner_withdraw_with_date_in_closed_month_is_rejected(): void
    {
        $admin = $this->admin();
        $this->closeMarch2024();

        $response = $this->actingAs($admin)
            ->post(route('admin.money.owner-withdraw'), [
                'amount' => 300,
                'date' => '2024-03-20',
            ]);

        $response->assertSessionHasErrors(['message' => 'This month is closed. Reopen it to make changes.']);
        $this->assertSame(
            0,
            MoneyTransaction::where('type', MoneyTransaction::TYPE_OWNER_WITHDRAWAL)->count()
        );
    }

    public function test_supplier_pay_with_date_in_closed_month_is_rejected(): void
    {
        $admin = $this->admin();

        $supplier = Supplier::create([
            'business_id' => Business::forCurrent()->id,
            'name' => 'Guard Supplier',
            'phone' => '123',
        ]);

        app(PurchaseService::class)->createFromItems(
            $supplier->id,
            [['product' => $this->product(), 'product_stock' => null, 'quantity' => 5, 'unit_cost' => 100]],
            0 // fully on credit → due 500
        );

        $this->closeMarch2024();

        // Payment BACKDATED into the closed month — must be blocked even
        // though today's month is open.
        $response = $this->actingAs($admin)
            ->post(route('admin.suppliers.pay', $supplier->id), [
                'amount' => 200,
                'date' => '2024-03-15',
            ]);

        $response->assertSessionHasErrors(['message' => 'This month is closed. Reopen it to make changes.']);
        $this->assertSame(
            0,
            MoneyTransaction::where('type', MoneyTransaction::TYPE_SUPPLIER_PAYMENT)->count()
        );
        $this->assertSame(500.0, (float) $supplier->purchases()->sum('due_amount'));
    }

    public function test_supplier_pay_today_when_only_current_month_open_succeeds(): void
    {
        $admin = $this->admin();

        $supplier = Supplier::create([
            'business_id' => Business::forCurrent()->id,
            'name' => 'Guard Supplier 2',
            'phone' => '456',
        ]);

        app(PurchaseService::class)->createFromItems(
            $supplier->id,
            [['product' => $this->product(), 'product_stock' => null, 'quantity' => 5, 'unit_cost' => 100]],
            0
        );

        $this->closeMarch2024(); // only March 2024 is closed; today is open

        $this->actingAs($admin)
            ->post(route('admin.suppliers.pay', $supplier->id), [
                'amount' => 200, // no date → today
            ]);

        $this->assertSame(
            200.0,
            (float) MoneyTransaction::where('type', MoneyTransaction::TYPE_SUPPLIER_PAYMENT)->sum('amount')
        );
    }

    public function test_bulk_delete_skips_orders_in_closed_months_and_reports_them(): void
    {
        $admin = $this->admin();
        $this->closeMarch2024();

        $closedOrder = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'customer_name' => 'Closed Month Customer',
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_CASH,
            'subtotal' => 100,
            'total' => 100,
            'paid_amount' => 100,
            'due_amount' => 0,
        ]);
        Order::whereKey($closedOrder->id)->update(['created_at' => Carbon::parse('2024-03-10'), 'paid_at' => Carbon::parse('2024-03-10')]);

        $openOrder = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'customer_name' => 'Open Month Customer',
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_CASH,
            'subtotal' => 100,
            'total' => 100,
            'paid_amount' => 100,
            'due_amount' => 0,
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.orders.bulk-delete'), [
                'ids' => [$closedOrder->id, $openOrder->id],
            ]);

        $response->assertJsonPath('success', true);
        $response->assertJsonPath('message', fn ($message) => str_contains($message, '1 skipped'));

        // Open order deleted; closed-month order survives.
        $this->assertNull($openOrder->fresh());
        $this->assertNotNull($closedOrder->fresh());
    }

    private function product(): Product
    {
        $category = Category::create([
            'name' => 'Guard Cat',
            'slug' => 'guard-cat-'.uniqid(),
            'is_active' => true,
        ]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Guard Item',
            'slug' => 'guard-item-'.uniqid(),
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
}
