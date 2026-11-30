<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StaffPermissionTest extends TestCase
{
    use RefreshDatabase;

    private function seedPermissions(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
    }

    private function makeUserWithRole(string $roleName, array $permissions): User
    {
        $role = Role::create(['name' => $roleName, 'guard_name' => 'web']);
        $role->syncPermissions($permissions);

        $user = User::factory()->create(['is_admin' => false]);
        Staff::create(['user_id' => $user->id, 'role_id' => $role->id]);
        $user->assignRole($role);

        return $user;
    }

    public function test_cashier_with_only_pos_permission_is_blocked_everywhere_except_pos(): void
    {
        $this->seedPermissions();
        $cashier = $this->makeUserWithRole('Cashier', ['view_pos', 'make_sale']);

        // Forbidden on every non-POS area.
        foreach (['admin.products.index', 'admin.orders.index', 'admin.money.index', 'admin.settings.index'] as $route) {
            $this->actingAs($cashier)
                ->get(route($route))
                ->assertForbidden();
        }

        // Dashboard is NOT forbidden: it renders with blank content (proofsell parity).
        $this->actingAs($cashier)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Last 7 Days Analytics')
            ->assertDontSee('Recent Orders');

        // Even a direct POST to a protected store action is forbidden.
        $this->actingAs($cashier)
            ->post(route('admin.products.store'), [])
            ->assertForbidden();

        // POS itself is allowed.
        $this->actingAs($cashier)
            ->get(route('admin.quick-sell.index'))
            ->assertOk();
    }

    public function test_cashier_sidebar_only_shows_permitted_menus(): void
    {
        $this->seedPermissions();
        $cashier = $this->makeUserWithRole('Cashier', ['view_pos', 'make_sale']);

        $this->actingAs($cashier)
            ->get(route('admin.quick-sell.index'))
            ->assertOk()
            ->assertSee('Quick Sell')
            ->assertDontSee('Money / Cash')
            ->assertDontSee('Monthly Closing');
    }

    public function test_viewer_role_can_read_but_not_mutate_products(): void
    {
        $this->seedPermissions();
        $viewer = $this->makeUserWithRole('Viewer', ['view_products']);

        $this->actingAs($viewer)
            ->get(route('admin.products.index'))
            ->assertOk();

        $this->actingAs($viewer)
            ->post(route('admin.products.store'), [])
            ->assertForbidden();
    }

    public function test_admin_retains_full_access(): void
    {
        $this->seedPermissions();
        $admin = User::factory()->create(['is_admin' => true]);

        foreach (['admin.products.index', 'admin.orders.index', 'admin.money.index', 'admin.settings.index', 'admin.dashboard'] as $route) {
            $this->actingAs($admin)
                ->get(route($route))
                ->assertOk();
        }
    }

    public function test_order_viewer_sees_frozen_status_controls_without_edit_orders(): void
    {
        $this->seedPermissions();
        $viewer = $this->makeUserWithRole('Order Viewer', ['view_orders']);

        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $viewer->id,
            'customer_name' => 'Test Customer',
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_UNPAID,
            'subtotal' => 100,
            'total' => 100,
            'paid_amount' => 0,
            'due_amount' => 100,
        ]);

        $this->actingAs($viewer)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            // Status controls are frozen (disabled inputs), not editable selects.
            ->assertDontSee('name="payment_status"', false)
            ->assertDontSee('name="status"', false)
            ->assertDontSee('admin/orders/'.$order->id.'/collect-due', false)
            // No delete, no tracking form either (edit_orders gate).
            ->assertDontSee('Delete this order?', false)
            ->assertDontSee('name="tracking_code"', false)
            // Sidebar: Sales & CRM header shows for view_orders without view_pos;
            // Operations / Catalog headers stay hidden (no such permissions).
            ->assertSee('Sales & CRM', false)
            ->assertDontSee('>Operations<', false)
            ->assertDontSee('>Catalog<', false);
    }

    public function test_staff_without_view_dashboard_gets_blank_dashboard(): void
    {
        $this->seedPermissions();
        $viewer = $this->makeUserWithRole('Order Viewer 2', ['view_orders']);

        $this->actingAs($viewer)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Last 7 Days Analytics');
    }

    public function test_orders_index_hides_delete_without_delete_orders_permission(): void
    {
        $this->seedPermissions();
        $viewer = $this->makeUserWithRole('Order Viewer 3', ['view_orders']);

        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $viewer->id,
            'customer_name' => 'Delete Me',
            'order_type' => Order::TYPE_ONLINE,
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_UNPAID,
            'subtotal' => 100,
            'total' => 100,
            'paid_amount' => 0,
            'due_amount' => 100,
        ]);

        $response = $this->actingAs($viewer)
            ->get(route('admin.orders.index'))
            ->assertOk();

        // Eye link stays (view_orders held); delete button must not render.
        $response->assertSee('title="View"', false);
        $response->assertDontSee('Delete this order?', false);
    }
}
