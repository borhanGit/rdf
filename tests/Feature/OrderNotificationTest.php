<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderUpdateNotification;
use App\Notifications\StarCustomerNotification;
use App\Services\OrderNotificationService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OrderNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(): Product
    {
        $category = Category::create([
            'name' => 'Notif Cat',
            'slug' => 'notif-cat-'.uniqid(),
            'is_active' => true,
        ]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Notif Product',
            'slug' => 'notif-product-'.uniqid(),
            'sku' => 'SKU-'.uniqid(),
            'price' => 300,
            'sale_price' => 300,
            'buying_price' => 150,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => false,
            'stock_qty' => 100,
            'is_active' => true,
        ]);
    }

    private function placeOrder(User $user, float $unitPrice, int $qty = 2, array $options = []): Order
    {
        $product = $this->makeProduct();

        $items = collect([
            [
                'cart_variation' => null,
                'effective_price' => $unitPrice,
                'cart_quantity' => $qty,
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'buying_price' => $product->buying_price ?? 0,
            ],
        ]);

        $customer = [
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '01711111111',
            'address' => 'Dhanmondi, Dhaka',
        ];

        $defaults = [
            'order_type' => Order::TYPE_ONLINE,
            'payment_method' => 'cod',
            'source' => 'web',
        ];

        return app(OrderService::class)->createFromCart($customer, $items, array_merge($defaults, $options));
    }

    public function test_new_order_notifies_all_admins(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();
        $order = $this->placeOrder($user, 300);

        Notification::assertSentTo($admin, NewOrderNotification::class);
        Notification::assertNotSentTo($user, NewOrderNotification::class);
    }

    public function test_status_update_notifies_customer(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $order = $this->placeOrder($user, 300);

        app(OrderNotificationService::class)->statusUpdated($order);

        Notification::assertSentTo(
            $user,
            OrderUpdateNotification::class,
            fn (OrderUpdateNotification $n) => $n->type === 'status'
        );
    }

    public function test_paid_update_notifies_customer(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $order = $this->placeOrder($user, 300);

        app(OrderNotificationService::class)->paid($order);

        Notification::assertSentTo(
            $user,
            OrderUpdateNotification::class,
            fn (OrderUpdateNotification $n) => $n->type === 'paid'
        );
    }

    public function test_becoming_star_on_prepaid_placement_notifies_once(): void
    {
        Notification::fake();
        Setting::set('star_customer_enabled', true);
        Setting::set('star_customer_threshold', 500);
        Setting::set('star_customer_discount_type', 'percentage');
        Setting::set('star_customer_discount_value', 10);

        $user = User::factory()->create();
        // Prepaid order (payment_method 'online') is counted immediately:
        // 300 * 2 = 600 >= 500 -> this order crosses the threshold.
        $order = $this->placeOrder($user, 300, 2, ['payment_method' => 'online']);

        Notification::assertSentTo(
            $user,
            StarCustomerNotification::class,
            fn (StarCustomerNotification $n) => $n->order->id === $order->id
        );

        // A later star-eligible order must NOT re-notify.
        $this->placeOrder($user, 300, 2, ['payment_method' => 'online']);
        Notification::assertSentToTimes($user, StarCustomerNotification::class, 1);
    }

    public function test_becoming_star_when_admin_marks_cod_order_paid(): void
    {
        Notification::fake();
        Setting::set('star_customer_enabled', true);
        Setting::set('star_customer_threshold', 500);
        Setting::set('star_customer_discount_type', 'percentage');
        Setting::set('star_customer_discount_value', 10);

        $user = User::factory()->create();
        // COD order starts unpaid, so no star status (and no discount) yet.
        $order = $this->placeOrder($user, 300);
        Notification::assertNotSentTo($user, StarCustomerNotification::class);

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->post(route('admin.orders.update-payment', $order), [
                'payment_status' => Order::PAYMENT_PAID,
                'transaction_id' => 'TXN-STAR',
            ])
            ->assertRedirect();

        // Once the order is fully paid the customer becomes a star, so the star
        // alert fires now (not at placement) and the payment is also notified.
        Notification::assertSentTo($user, StarCustomerNotification::class);
        Notification::assertSentTo(
            $user,
            OrderUpdateNotification::class,
            fn (OrderUpdateNotification $n) => $n->type === 'paid'
        );
    }

    public function test_collecting_due_payment_that_crosses_threshold_notifies_star(): void
    {
        Notification::fake();
        Setting::set('star_customer_enabled', true);
        Setting::set('star_customer_threshold', 500);
        Setting::set('star_customer_discount_type', 'flat');
        Setting::set('star_customer_discount_value', 100);

        $user = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);

        $order = Order::create([
            'order_number' => 'ORD-DUE-1',
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'subtotal' => 600,
            'discount' => 0,
            'cod_charge' => 0,
            'total' => 600,
            'paid_amount' => 0,
            'due_amount' => 600,
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_DUE,
            'status' => Order::STATUS_DELIVERED,
            'order_type' => Order::TYPE_ONLINE,
            'source' => 'web',
        ]);

        // No star yet — the due balance is unpaid.
        Notification::assertNotSentTo($user, StarCustomerNotification::class);

        // Admin collects the full due; this crosses the threshold.
        $this->actingAs($admin)
            ->post(route('admin.orders.collect-due', $order), ['amount' => 600])
            ->assertRedirect();

        Notification::assertSentTo($user, StarCustomerNotification::class);
    }

    public function test_admin_status_change_endpoint_notifies_customer(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $order = $this->placeOrder($user, 300);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->post(route('admin.orders.update-status', $order), ['status' => Order::STATUS_DELIVERED])
            ->assertRedirect();

        Notification::assertSentTo(
            $user,
            OrderUpdateNotification::class,
            fn (OrderUpdateNotification $n) => $n->type === 'status'
        );
    }

    public function test_admin_payment_endpoint_notifies_customer(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $order = $this->placeOrder($user, 300);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->post(route('admin.orders.update-payment', $order), [
                'payment_status' => Order::PAYMENT_PAID,
                'transaction_id' => 'TXN-1',
            ])
            ->assertRedirect();

        Notification::assertSentTo(
            $user,
            OrderUpdateNotification::class,
            fn (OrderUpdateNotification $n) => $n->type === 'paid'
        );
    }

    public function test_notification_read_marks_read_and_redirects(): void
    {
        $user = User::factory()->create();
        $order = $this->placeOrder($user, 300);
        $user->notify(new OrderUpdateNotification($order, 'status'));
        $notification = $user->notifications()->first();

        $this->actingAs($user)
            ->get(route('notifications.read', $notification->id))
            ->assertRedirect(route('account.orders.show', $order));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_mark_all_read_clears_unread(): void
    {
        $user = User::factory()->create();
        $order = $this->placeOrder($user, 300);
        $user->notify(new OrderUpdateNotification($order, 'status'));
        $user->notify(new StarCustomerNotification($user, $order));
        $this->assertSame(2, $user->unreadNotifications()->count());

        $this->actingAs($user)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $user->unreadNotifications()->count());
    }
}
