<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\District;
use App\Models\Division;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\CartService;
use App\Services\StarCustomerService;
use Database\Seeders\BangladeshLocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StarCustomerTest extends TestCase
{
    use RefreshDatabase;

    private function product(float $price = 500): Product
    {
        $category = Category::create([
            'name' => 'Star Cat',
            'slug' => 'star-cat-'.uniqid(),
            'is_active' => true,
        ]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Star Product',
            'slug' => 'star-product-'.uniqid(),
            'price' => $price,
            'sale_price' => $price,
            'buying_price' => 300,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
            'stock_qty' => 100,
            'is_active' => true,
        ]);
    }

    private function paidOrder(int $userId, float $amount, ?Carbon $when = null): void
    {
        $user = User::find($userId);

        Order::create([
            'order_number' => 'ORD-'.uniqid(),
            'user_id' => $userId,
            'customer_name' => $user?->name ?? 'Prior',
            'subtotal' => $amount,
            'discount' => 0,
            'cod_charge' => 0,
            'total' => $amount,
            'paid_amount' => $amount,
            'due_amount' => 0,
            'payment_method' => 'cash',
            'payment_status' => Order::PAYMENT_CASH,
            'status' => Order::STATUS_DELIVERED,
            'order_type' => Order::TYPE_ONLINE,
            'source' => 'admin',
            'created_at' => $when ?? now(),
            'updated_at' => $when ?? now(),
        ]);
    }

    private function configStar(float $threshold, string $type, float $value): void
    {
        Setting::set('star_customer_enabled', true);
        Setting::set('star_customer_threshold', $threshold);
        Setting::set('star_customer_discount_type', $type);
        Setting::set('star_customer_discount_value', $value);
    }

    public function test_monthly_paid_spend_counts_only_paid_and_excludes_cancelled(): void
    {
        $user = User::factory()->create();
        $this->paidOrder($user->id, 300);
        $this->paidOrder($user->id, 200);
        $this->paidOrder($user->id, 999); // cancelled — must be ignored

        Order::latest('id')->first()->update([
            'status' => Order::STATUS_CANCELLED,
            'paid_amount' => 999,
        ]);

        $service = app(StarCustomerService::class);
        $this->assertSame(500.0, $service->monthlyPaidSpend($user->id));
    }

    public function test_unpaid_cod_order_does_not_count_until_paid(): void
    {
        // A COD order that has not been paid yet must NOT count toward the
        // monthly spend — a customer only becomes a star after the order is
        // fully paid, and only then do later orders earn the reward.
        $this->configStar(500, 'percentage', 10);
        $user = User::factory()->create(['name' => 'Unpaid COD']);

        Order::create([
            'order_number' => 'ORD-UNPAID-1',
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'subtotal' => 600,
            'discount' => 0,
            'cod_charge' => 0,
            'total' => 600,
            'paid_amount' => 0,
            'due_amount' => 600,
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_UNPAID,
            'status' => Order::STATUS_DELIVERED,
            'order_type' => Order::TYPE_ONLINE,
            'source' => 'web',
        ]);

        $service = app(StarCustomerService::class);
        $this->assertSame(0.0, $service->monthlyPaidSpend($user->id));
        $this->assertFalse($service->isStar($user->id, 0));
    }

    public function test_partial_due_payment_counts_toward_star_spend(): void
    {
        // When the customer pays a partial/due amount, the recorded paid_amount
        // accumulates and counts toward the threshold — so they can become a
        // star customer from a series of partial payments, not only one full one.
        $this->configStar(500, 'percentage', 10);
        $user = User::factory()->create(['name' => 'Partial Payer']);

        // First partial payment of 300.
        Order::create([
            'order_number' => 'ORD-P1',
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'subtotal' => 600,
            'discount' => 0,
            'cod_charge' => 0,
            'total' => 600,
            'paid_amount' => 300,
            'due_amount' => 300,
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_PARTIAL,
            'status' => Order::STATUS_DELIVERED,
            'order_type' => Order::TYPE_ONLINE,
            'source' => 'web',
        ]);

        $service = app(StarCustomerService::class);
        $this->assertSame(300.0, $service->monthlyPaidSpend($user->id));
        $this->assertFalse($service->isStar($user->id, 0));

        // Second partial payment of 300 (e.g. another order, or the same one
        // topped up) pushes the paid total over the threshold.
        Order::create([
            'order_number' => 'ORD-P2',
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'subtotal' => 300,
            'discount' => 0,
            'cod_charge' => 0,
            'total' => 300,
            'paid_amount' => 300,
            'due_amount' => 0,
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_PARTIAL,
            'status' => Order::STATUS_DELIVERED,
            'order_type' => Order::TYPE_ONLINE,
            'source' => 'web',
        ]);

        $this->assertSame(600.0, $service->monthlyPaidSpend($user->id));
        $this->assertTrue($service->isStar($user->id, 0));
    }

    public function test_is_star_requires_enabled_and_threshold_reached(): void
    {
        $user = User::factory()->create();
        $this->paidOrder($user->id, 600);
        $service = app(StarCustomerService::class);

        // Disabled → never a star.
        Setting::set('star_customer_enabled', false);
        Setting::set('star_customer_threshold', 500);
        $this->assertFalse($service->isStar($user->id, 0));

        // Enabled, paid 600 >= 500 → star.
        Setting::set('star_customer_enabled', true);
        $this->assertTrue($service->isStar($user->id, 0));

        // Threshold raised above paid spend → not a star (unless prospective pushes over).
        Setting::set('star_customer_threshold', 1000);
        $this->assertFalse($service->isStar($user->id, 0));
        $this->assertTrue($service->isStar($user->id, 500)); // crossing order qualifies
    }

    public function test_discount_amount_percentage_and_flat(): void
    {
        $service = app(StarCustomerService::class);
        $this->configStar(500, 'percentage', 10);
        $this->assertSame(50.0, $service->discountAmount(500));

        $this->configStar(500, 'flat', 80);
        $this->assertSame(80.0, $service->discountAmount(500));

        // Flat never exceeds the subtotal.
        $this->configStar(500, 'flat', 999);
        $this->assertSame(500.0, $service->discountAmount(500));

        // Disabled → no discount.
        Setting::set('star_customer_enabled', false);
        $this->assertSame(0.0, $service->discountAmount(500));
    }

    public function test_checkout_applies_star_discount_when_already_star(): void
    {
        $this->seed(BangladeshLocationSeeder::class);
        $this->configStar(500, 'percentage', 10);

        $user = User::factory()->create();
        $this->paidOrder($user->id, 600); // already over threshold

        $product = $this->product(500);
        app(CartService::class)->add($product->id, 1); // subtotal 500

        $this->actingAs($user)
            ->post(route('checkout.place-order'), [
                'customer_name' => 'Star',
                'customer_email' => 'star@example.com',
                'customer_phone' => '01711111111',
                'division_id' => Division::where('name', 'Dhaka')->value('id'),
                'district_id' => District::where('name', 'Dhaka')->value('id'),
                'shipping_address' => 'Addr',
                'payment_method' => 'cod',
            ]);

        $order = Order::latest('id')->first();
        $this->assertSame(50.0, (float) $order->discount);
        $this->assertSame(450.0, (float) $order->total);
    }

    public function test_checkout_first_order_gets_no_discount_even_when_crossing_threshold(): void
    {
        $this->seed(BangladeshLocationSeeder::class);
        $this->configStar(500, 'flat', 100);

        $user = User::factory()->create();
        // No prior paid orders; this COD order crosses the threshold but is not
        // paid yet, so it must NOT receive the star discount.
        $product = $this->product(600);
        app(CartService::class)->add($product->id, 1);

        $this->actingAs($user)
            ->post(route('checkout.place-order'), [
                'customer_name' => 'First',
                'customer_email' => 'first@example.com',
                'customer_phone' => '01711111112',
                'division_id' => Division::where('name', 'Dhaka')->value('id'),
                'district_id' => District::where('name', 'Dhaka')->value('id'),
                'shipping_address' => 'Addr',
                'payment_method' => 'cod',
            ]);

        $order = Order::latest('id')->first();
        $this->assertSame(0.0, (float) $order->discount);
        $this->assertSame(600.0, (float) $order->total);
    }

    public function test_checkout_discount_applies_to_later_orders_after_becoming_star(): void
    {
        $this->seed(BangladeshLocationSeeder::class);
        $this->configStar(500, 'flat', 100);

        $user = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);

        // First COD order crosses the threshold but gets no discount.
        app(CartService::class)->add($this->product(600)->id, 1);
        $this->actingAs($user)
            ->post(route('checkout.place-order'), [
                'customer_name' => 'First',
                'customer_email' => 'first@example.com',
                'customer_phone' => '01711111115',
                'division_id' => Division::where('name', 'Dhaka')->value('id'),
                'district_id' => District::where('name', 'Dhaka')->value('id'),
                'shipping_address' => 'Addr',
                'payment_method' => 'cod',
            ]);
        $first = Order::latest('id')->first();
        $this->assertSame(0.0, (float) $first->discount);

        // Admin records full payment -> customer becomes a star.
        $this->actingAs($admin)
            ->post(route('admin.orders.update-payment', $first), [
                'payment_status' => Order::PAYMENT_PAID,
                'transaction_id' => 'TXN-STAR',
            ]);

        // Every later order this month now earns the discount.
        app(CartService::class)->add($this->product(300)->id, 1);
        $this->actingAs($user)
            ->post(route('checkout.place-order'), [
                'customer_name' => 'Second',
                'customer_email' => 'second@example.com',
                'customer_phone' => '01711111116',
                'division_id' => Division::where('name', 'Dhaka')->value('id'),
                'district_id' => District::where('name', 'Dhaka')->value('id'),
                'shipping_address' => 'Addr',
                'payment_method' => 'cod',
            ]);
        $second = Order::latest('id')->first();
        $this->assertSame(100.0, (float) $second->discount);
    }

    public function test_checkout_no_star_discount_for_non_star(): void
    {
        $this->seed(BangladeshLocationSeeder::class);
        $this->configStar(5000, 'percentage', 10); // threshold high

        // Logged-in but not a star.
        $user = User::factory()->create();
        $product = $this->product(500);
        app(CartService::class)->add($product->id, 1);

        $this->actingAs($user)
            ->post(route('checkout.place-order'), [
                'customer_name' => 'Plain',
                'customer_email' => 'plain@example.com',
                'customer_phone' => '01711111113',
                'division_id' => Division::where('name', 'Dhaka')->value('id'),
                'district_id' => District::where('name', 'Dhaka')->value('id'),
                'shipping_address' => 'Addr',
                'payment_method' => 'cod',
            ]);

        $order = Order::latest('id')->first();
        $this->assertSame(0.0, (float) $order->discount);
    }

    public function test_guest_checkout_has_no_user_id_and_no_star_discount(): void
    {
        $this->seed(BangladeshLocationSeeder::class);
        $this->configStar(5000, 'percentage', 10); // threshold high

        // No actingAs — a fresh request with no authenticated user.
        $product = $this->product(500);
        app(CartService::class)->add($product->id, 1);

        $this->post(route('checkout.place-order'), [
            'customer_name' => 'Guest',
            'customer_email' => 'guest@example.com',
            'customer_phone' => '01711111114',
            'division_id' => Division::where('name', 'Dhaka')->value('id'),
            'district_id' => District::where('name', 'Dhaka')->value('id'),
            'shipping_address' => 'Addr',
            'payment_method' => 'cod',
        ]);

        $guestOrder = Order::latest('id')->first();
        $this->assertNull($guestOrder->user_id);
        $this->assertSame(0.0, (float) $guestOrder->discount);
    }

    public function test_quicksell_star_customer_endpoint_reports_status(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->configStar(500, 'percentage', 10);

        $star = User::factory()->create();
        $this->paidOrder($star->id, 600);

        $plain = User::factory()->create();

        $this->actingAs($admin)
            ->getJson(route('admin.quick-sell.star-customer', $star).'?subtotal=200')
            ->assertOk()
            ->assertJson(['is_star' => true, 'discount_type' => 'percentage', 'discount_value' => 10]);

        $this->actingAs($admin)
            ->getJson(route('admin.quick-sell.star-customer', $plain).'?subtotal=200')
            ->assertOk()
            ->assertJson(['is_star' => false]);
    }

    public function test_quicksell_customer_search_includes_star_status(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->configStar(500, 'percentage', 10);

        $star = User::factory()->create(['name' => 'Star Searcher']);
        $this->paidOrder($star->id, 600); // over threshold -> star

        $plain = User::factory()->create(['name' => 'Plain Searcher']);

        $this->actingAs($admin)
            ->getJson(route('admin.quick-sell.customer.search', ['q' => 'Searcher']))
            ->assertOk()
            ->assertJsonFragment(['id' => $star->id, 'is_star' => true])
            ->assertJsonFragment(['id' => $plain->id, 'is_star' => false]);
    }

    public function test_settings_star_customer_tab_and_update(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.settings.index', ['tab' => 'star']))
            ->assertOk()
            ->assertSee('Star Customer');

        $this->actingAs($admin)
            ->post(route('admin.settings.star-customer.update'), [
                'star_customer_enabled' => '1',
                'star_customer_threshold' => 2000,
                'star_customer_discount_type' => 'flat',
                'star_customer_discount_value' => 150,
            ])
            ->assertRedirect();

        $this->assertSame('1', Setting::get('star_customer_enabled'));
        $this->assertSame('2000', (string) Setting::get('star_customer_threshold'));
        $this->assertSame('flat', Setting::get('star_customer_discount_type'));
        $this->assertSame('150', (string) Setting::get('star_customer_discount_value'));
    }

    public function test_admin_top_customers_report_filters_and_badges_star_customers(): void
    {
        $this->configStar(500, 'percentage', 10);

        $star = User::factory()->create(['name' => 'Star User']);
        $this->paidOrder($star->id, 600); // over threshold → star

        $plain = User::factory()->create(['name' => 'Plain User']);
        $this->paidOrder($plain->id, 100); // under threshold → not a star

        $admin = User::factory()->create(['is_admin' => true]);

        // Unfiltered report shows both and badges the star customer.
        $this->actingAs($admin)
            ->get(route('admin.reports.customers'))
            ->assertOk()
            ->assertSee('Star User')
            ->assertSee('Plain User')
            ->assertSee('Star customer'); // badge tooltip

        // Star-only filter shows the star customer, hides the plain one.
        $this->actingAs($admin)
            ->get(route('admin.reports.customers', ['star' => 1]))
            ->assertOk()
            ->assertSee('Star User')
            ->assertDontSee('Plain User');
    }

    public function test_customer_directory_no_longer_has_star_filter(): void
    {
        $this->configStar(500, 'percentage', 10);
        $star = User::factory()->create(['name' => 'Star User']);
        $this->paidOrder($star->id, 600);

        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Star User')
            ->assertDontSee('Star Customers'); // filter chip removed
    }

    public function test_cod_delivered_order_counts_total_when_paid_amount_is_zero(): void
    {
        // Real-world case: a COD order marked delivered with payment_status
        // 'paid' but paid_amount still 0 until a payment is recorded. The spend
        // must come from the order total, otherwise star status is never earned.
        $this->configStar(500, 'percentage', 10);
        $user = User::factory()->create(['name' => 'COD User']);

        $when = now()->startOfMonth()->addDays(3);
        Order::create([
            'order_number' => 'ORD-COD-1',
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'subtotal' => 940,
            'discount' => 0,
            'cod_charge' => 0,
            'total' => 940,
            'paid_amount' => 0,
            'due_amount' => 940,
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_PAID,
            'status' => Order::STATUS_DELIVERED,
            'order_type' => Order::TYPE_ONLINE,
            'source' => 'web',
            'created_at' => $when,
            'updated_at' => $when,
        ]);

        $service = app(StarCustomerService::class);

        $this->assertTrue(
            $service->isStar($user->id, 0),
            'COD delivered order total should count toward star status even when paid_amount is 0.'
        );
        $this->assertContains($user->id, $service->starUserIdsThisMonth());
    }
}
