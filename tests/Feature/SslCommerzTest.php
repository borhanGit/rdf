<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\District;
use App\Models\Division;
use App\Models\GatewayTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Staff;
use App\Models\User;
use App\Services\CartService;
use Database\Seeders\BangladeshLocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SslCommerzTest extends TestCase
{
    use RefreshDatabase;

    private function seedGateway(): void
    {
        Setting::set('payment_methods', 'cod,sslcommerz');
        Setting::set('sslcommerz_store_id', 'teststore');
        Setting::set('sslcommerz_store_passwd', 'testpass');
        Setting::set('sslcommerz_sandbox', '1');
    }

    private function product(): Product
    {
        $category = Category::create(['name' => 'SSL Cat', 'slug' => 'ssl-cat'.uniqid(), 'is_active' => true]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'SSL Item',
            'slug' => 'ssl-item-'.uniqid(),
            'price' => 500,
            'sale_price' => 500,
            'buying_price' => 300,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
            'stock_qty' => 100,
            'is_active' => true,
        ]);
    }

    private function sslOrder(array $overrides = []): Order
    {
        $user = User::factory()->create(['is_admin' => false]);

        return Order::create(array_merge([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $user->id,
            'customer_name' => 'SSL Buyer',
            'customer_email' => 'ssl@example.com',
            'customer_phone' => '01722222222',
            'shipping_address' => 'House 1, Road 2',
            'payment_method' => 'sslcommerz',
            'payment_status' => Order::PAYMENT_UNPAID,
            'status' => Order::STATUS_PENDING,
            'order_type' => Order::TYPE_ONLINE,
            'subtotal' => 500,
            'total' => 500,
            'discount' => 0,
            'cod_charge' => 0,
            'paid_amount' => 0,
            'due_amount' => 500,
        ], $overrides));
    }

    private function validPayload(Order $order, array $overrides = []): array
    {
        return array_merge([
            'status' => 'VALID',
            'tran_id' => $order->order_number,
            'amount' => 500,
            'currency' => 'BDT',
            'bank_tran_id' => 'BANK-'.uniqid(),
            'val_id' => 'VAL-'.uniqid(),
            'value_a' => $order->id,
        ], $overrides);
    }

    // ── Order creation (verify-first: born unpaid) ──────────────────────

    public function test_checkout_with_sslcommerz_creates_unpaid_order_and_redirects_to_pay_page(): void
    {
        $this->seed(BangladeshLocationSeeder::class);
        $this->seedGateway();
        Setting::set('cod_charge_inside', 60);
        Setting::set('cod_charge_outside', 130);

        app(CartService::class)->add($this->product()->id, 2); // subtotal 1000

        $division = Division::where('name', 'Dhaka')->value('id');
        $district = District::where('name', 'Dhaka')->where('division_id', $division)->value('id');

        $response = $this->post(route('checkout.place-order'), [
            'customer_name' => 'Test Customer',
            'customer_email' => 'cust@example.com',
            'customer_phone' => '01711111111',
            'division_id' => $division,
            'district_id' => $district,
            'shipping_address' => 'House 12, Road 5',
            'payment_method' => 'sslcommerz',
        ]);

        $order = Order::latest('id')->first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('checkout.payment', ['order' => $order->id]));

        // Verify-first: born unpaid, full amount due, no paid_at (1000 + 60 COD charge).
        $this->assertSame(Order::PAYMENT_UNPAID, $order->payment_status);
        $this->assertSame(0.0, (float) $order->paid_amount);
        $this->assertSame(1060.0, (float) $order->due_amount);
        $this->assertNull($order->paid_at);
    }

    public function test_checkout_still_marks_stripe_orders_paid_at_birth(): void
    {
        // Regression guard for §10.8: the sslcommerz change must not alter Stripe.
        $this->seed(BangladeshLocationSeeder::class);
        Setting::set('payment_methods', 'cod,stripe');

        app(CartService::class)->add($this->product()->id, 1);

        $division = Division::where('name', 'Dhaka')->value('id');
        $district = District::where('name', 'Dhaka')->where('division_id', $division)->value('id');

        $this->post(route('checkout.place-order'), [
            'customer_name' => 'Test Customer',
            'customer_email' => 'cust@example.com',
            'customer_phone' => '01711111111',
            'division_id' => $division,
            'district_id' => $district,
            'shipping_address' => 'House 12, Road 5',
            'payment_method' => 'stripe',
        ]);

        $order = Order::latest('id')->first();
        $this->assertSame(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertSame(500.0, (float) $order->paid_amount);
        $this->assertNotNull($order->paid_at);
    }

    // ── Session creation ────────────────────────────────────────────────

    public function test_session_redirects_to_gateway_and_records_pending_transaction(): void
    {
        $this->seedGateway();
        $order = $this->sslOrder();

        Http::fake([
            '*/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'sessionkey' => 'sk123',
                'GatewayPageURL' => 'https://sandbox.sslcommerz.com/gwprocess/v4/checkout?key=sk123',
            ]),
        ]);

        $response = $this->post(route('payment.sslcommerz.session', $order));

        $response->assertRedirect('https://sandbox.sslcommerz.com/gwprocess/v4/checkout?key=sk123');

        // Required shipping block must be sent or the gateway rejects with
        // "Invalid Information! 'ship_name' is missing."
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'gwprocess/v4/api.php')
                && $request['ship_name'] !== null
                && $request['ship_name'] !== ''
                && $request['ship_add1'] !== null
                && $request['ship_city'] !== null
                && $request['ship_postcode'] !== null
                && $request['ship_country'] === 'BAN';
        });

        $this->assertDatabaseHas('gateway_transactions', [
            'order_id' => $order->id,
            'method' => 'sslcommerz',
            'status' => GatewayTransaction::STATUS_PENDING,
        ]);
        $this->assertSame(Order::PAYMENT_UNPAID, $order->fresh()->payment_status);
    }

    public function test_session_failure_shows_error_and_records_failed(): void
    {
        $this->seedGateway();
        $order = $this->sslOrder();

        Http::fake([
            '*/gwprocess/v4/api.php' => Http::response([
                'status' => 'FAILED',
                'failedreason' => 'Store credential mismatch',
            ]),
        ]);

        $response = $this->post(route('payment.sslcommerz.session', $order));

        $response->assertRedirect(route('checkout.payment', ['order' => $order->id]));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('gateway_transactions', [
            'order_id' => $order->id,
            'status' => GatewayTransaction::STATUS_FAILED,
        ]);
        $this->assertSame(Order::PAYMENT_UNPAID, $order->fresh()->payment_status);
    }

    public function test_session_on_paid_order_redirects_to_thankyou_without_calling_gateway(): void
    {
        $this->seedGateway();
        $order = $this->sslOrder(['payment_status' => Order::PAYMENT_PAID, 'paid_amount' => 500, 'due_amount' => 0]);

        Http::fake();

        $response = $this->post(route('payment.sslcommerz.session', $order));

        $response->assertRedirect(route('orders.thankyou', ['order' => $order->id]));
        Http::assertNothingSent();
    }

    // ── Verified return (success) ───────────────────────────────────────

    public function test_valid_return_marks_order_paid(): void
    {
        $this->seedGateway();
        $order = $this->sslOrder();
        $payload = $this->validPayload($order);

        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response($payload),
        ]);

        $response = $this->get(route('payment.sslcommerz.success', ['order' => $order, 'val_id' => $payload['val_id']]));

        $response->assertRedirect(route('orders.thankyou', ['order' => $order->id]));

        $fresh = $order->fresh();
        $this->assertSame(Order::PAYMENT_PAID, $fresh->payment_status);
        $this->assertSame(500.0, (float) $fresh->paid_amount);
        $this->assertSame(0.0, (float) $fresh->due_amount);
        $this->assertNotNull($fresh->paid_at);
        $this->assertSame($payload['bank_tran_id'], $fresh->transaction_id);

        $this->assertDatabaseHas('gateway_transactions', [
            'order_id' => $order->id,
            'val_id' => $payload['val_id'],
            'status' => GatewayTransaction::STATUS_VALID,
        ]);

        // No ledger write: gateway money never touches the cash till (§10).
        $this->assertDatabaseCount('money_transactions', 0);
    }

    public function test_invalid_val_id_keeps_order_unpaid(): void
    {
        $this->seedGateway();
        $order = $this->sslOrder();

        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'INVALID',
                'tran_id' => $order->order_number,
                'amount' => 500,
            ]),
        ]);

        $response = $this->get(route('payment.sslcommerz.success', ['order' => $order, 'val_id' => 'VAL-BAD']));

        $response->assertRedirect(route('checkout.payment', ['order' => $order->id]));
        $this->assertSame(Order::PAYMENT_UNPAID, $order->fresh()->payment_status);
        $this->assertDatabaseHas('gateway_transactions', [
            'order_id' => $order->id,
            'status' => GatewayTransaction::STATUS_INVALID,
        ]);
    }

    public function test_amount_mismatch_is_rejected_even_when_gateway_says_valid(): void
    {
        $this->seedGateway();
        $order = $this->sslOrder();

        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response($this->validPayload($order, ['amount' => 100])),
        ]);

        $response = $this->get(route('payment.sslcommerz.success', ['order' => $order, 'val_id' => 'VAL-MISMATCH']));

        $response->assertRedirect(route('checkout.payment', ['order' => $order->id]));
        $this->assertSame(Order::PAYMENT_UNPAID, $order->fresh()->payment_status);
        $this->assertDatabaseHas('gateway_transactions', [
            'order_id' => $order->id,
            'status' => GatewayTransaction::STATUS_INVALID,
        ]);
    }

    public function test_foreign_tran_id_is_rejected(): void
    {
        $this->seedGateway();
        $order = $this->sslOrder();

        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response($this->validPayload($order, ['tran_id' => 'OTHER-ORDER'])),
        ]);

        $this->get(route('payment.sslcommerz.success', ['order' => $order, 'val_id' => 'VAL-FOREIGN']));

        $this->assertSame(Order::PAYMENT_UNPAID, $order->fresh()->payment_status);
    }

    public function test_gateway_post_return_marks_order_paid(): void
    {
        // SSLCommerz returns via cross-site browser POST (405 regression guard).
        $this->seedGateway();
        $order = $this->sslOrder();
        $payload = $this->validPayload($order);

        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response($payload),
        ]);

        $response = $this->post(route('payment.sslcommerz.success', ['order' => $order]), [
            'val_id' => $payload['val_id'],
        ]);

        $response->assertRedirect(route('orders.thankyou', ['order' => $order->id]));
        $this->assertSame(Order::PAYMENT_PAID, $order->fresh()->payment_status);
    }

    // ── Fail / cancel returns ───────────────────────────────────────────

    public function test_fail_and_cancel_returns_keep_order_unpaid(): void
    {
        $this->seedGateway();
        $order = $this->sslOrder();
        Http::fake();

        $fail = $this->get(route('payment.sslcommerz.fail', ['order' => $order, 'val_id' => 'VAL-F']));
        $fail->assertRedirect(route('checkout.payment', ['order' => $order->id]));

        $cancel = $this->get(route('payment.sslcommerz.cancel', $order));
        $cancel->assertRedirect(route('checkout.payment', ['order' => $order->id]));

        $this->assertSame(Order::PAYMENT_UNPAID, $order->fresh()->payment_status);
        $this->assertSame(2, GatewayTransaction::where('order_id', $order->id)->where('status', GatewayTransaction::STATUS_FAILED)->count());
    }

    // ── IPN ─────────────────────────────────────────────────────────────

    public function test_ipn_settles_order_and_is_idempotent(): void
    {
        $this->seedGateway();
        $order = $this->sslOrder();
        $payload = $this->validPayload($order, ['val_id' => 'VAL-IPN']);

        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response($payload),
        ]);

        $this->post(route('payment.sslcommerz.ipn'), ['val_id' => 'VAL-IPN', 'tran_id' => $order->order_number])
            ->assertOk()
            ->assertSeeText('OK');

        $this->assertSame(Order::PAYMENT_PAID, $order->fresh()->payment_status);

        // Second IPN for the same payment must not double-record.
        $validCount = GatewayTransaction::where('order_id', $order->id)
            ->where('status', GatewayTransaction::STATUS_VALID)->count();

        $this->post(route('payment.sslcommerz.ipn'), ['val_id' => 'VAL-IPN', 'tran_id' => $order->order_number])
            ->assertOk();

        $this->assertSame($validCount, GatewayTransaction::where('order_id', $order->id)
            ->where('status', GatewayTransaction::STATUS_VALID)->count());
        $this->assertSame(500.0, (float) $order->fresh()->paid_amount);
    }

    public function test_ipn_ignores_unknown_order_and_missing_val_id(): void
    {
        $this->seedGateway();
        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response($this->validPayload($this->sslOrder(), ['tran_id' => 'NO-SUCH-ORDER'])),
        ]);

        $this->post(route('payment.sslcommerz.ipn'), ['val_id' => 'VAL-UNKNOWN'])->assertOk();

        // Missing val_id → Form Request rejects, never settles anything.
        $this->post(route('payment.sslcommerz.ipn'), [], ['Accept' => 'application/json'])->assertStatus(422);
    }

    // ── Admin settings save (permission already seeded: update_settings) ──

    public function test_admin_can_save_sslcommerz_settings_and_toggle_method(): void
    {
        $this->seedPermissions();

        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post(route('admin.settings.sslcommerz.update'), [
            'sslcommerz_enabled' => 1,
            'sslcommerz_store_id' => 'mystore',
            'sslcommerz_store_passwd' => 'secret',
            'sslcommerz_sandbox' => 1,
        ])->assertRedirect(route('admin.settings.index', ['tab' => 'payments']));

        $this->assertSame('mystore', Setting::get('sslcommerz_store_id'));
        $this->assertStringContainsString('sslcommerz', Setting::get('payment_methods', ''));

        // Disabling removes it from checkout again.
        $this->actingAs($admin)->post(route('admin.settings.sslcommerz.update'), [
            'sslcommerz_store_id' => 'mystore',
            'sslcommerz_store_passwd' => 'secret',
            'sslcommerz_sandbox' => 1,
        ])->assertRedirect();

        $this->assertStringNotContainsString('sslcommerz', Setting::get('payment_methods', ''));
    }

    public function test_admin_without_update_settings_cannot_save_sslcommerz_settings(): void
    {
        $this->seedPermissions();

        $role = Role::create(['name' => 'Settings Reader', 'guard_name' => 'web']);
        $role->syncPermissions(['view_settings']);
        $staff = User::factory()->create(['is_admin' => false]);
        Staff::create(['user_id' => $staff->id, 'role_id' => $role->id]);
        $staff->assignRole($role);

        $this->actingAs($staff)->post(route('admin.settings.sslcommerz.update'), [
            'sslcommerz_store_id' => 'x',
        ])->assertForbidden();
    }

    private function seedPermissions(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
    }
}
