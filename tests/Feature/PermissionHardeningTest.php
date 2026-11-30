<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Staff;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PermissionHardeningTest extends TestCase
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

    private function makeProduct(string $name): Product
    {
        $category = Category::firstOrCreate(['name' => 'Audit Cat', 'slug' => 'audit-cat']);

        return Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)).'-'.uniqid(),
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

    private function makeDueOrder(User $customer): Order
    {
        return Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'order_type' => Order::TYPE_ONLINE,
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_DUE,
            'subtotal' => 500,
            'total' => 500,
            'paid_amount' => 0,
            'due_amount' => 500,
        ]);
    }

    // ── A: server-side holes ────────────────────────────────────────────

    public function test_settings_social_media_update_requires_update_settings(): void
    {
        $this->seedPermissions();
        $staff = $this->makeUserWithRole('Social Intruder', ['view_settings', 'view_orders']);

        $this->actingAs($staff)
            ->post(route('admin.settings.social-media.update'), [
                'social_media' => [
                    'facebook' => 'https://facebook.com/hacked',
                ],
            ])
            ->assertForbidden();
    }

    public function test_report_pdfs_require_view_reports(): void
    {
        $this->seedPermissions();
        $staff = $this->makeUserWithRole('No Reports Peeker', ['view_orders']);

        $this->actingAs($staff)
            ->get(route('admin.reports.profit-loss.pdf'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('admin.reports.collections.pdf'))
            ->assertForbidden();
    }

    public function test_search_only_returns_permitted_entity_types(): void
    {
        $this->seedPermissions();

        $this->makeProduct('Zzfindme Product');
        $customer = User::factory()->create(['name' => 'Zzfindme Person', 'is_admin' => false]);
        Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $customer->id,
            'customer_name' => 'Zzfindme Person',
            'order_type' => Order::TYPE_ONLINE,
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_UNPAID,
            'subtotal' => 100,
            'total' => 100,
            'paid_amount' => 0,
            'due_amount' => 100,
        ]);

        // Orders-only staff: sees the order, never products or customers.
        $ordersOnly = $this->makeUserWithRole('Search Orders Only', ['view_orders']);
        $this->actingAs($ordersOnly)
            ->get(route('admin.search.api', ['q' => 'zzfindme']))
            ->assertOk()
            ->assertJsonFragment(['type' => 'order'])
            ->assertJsonMissing(['type' => 'product'])
            ->assertJsonMissing(['type' => 'customer']);

        // Admin sees everything.
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->get(route('admin.search.api', ['q' => 'zzfindme']))
            ->assertOk()
            ->assertJsonFragment(['type' => 'order'])
            ->assertJsonFragment(['type' => 'product'])
            ->assertJsonFragment(['type' => 'customer']);
    }

    // ── B: cash collection requires edit_orders ─────────────────────────

    public function test_report_cash_collection_requires_edit_orders(): void
    {
        $this->seedPermissions();
        $customer = User::factory()->create(['is_admin' => false]);
        $order = $this->makeDueOrder($customer);

        $reportsOnly = $this->makeUserWithRole('Reports Reader', ['view_reports']);

        $this->actingAs($reportsOnly)
            ->post(route('admin.reports.due-orders.collect', $customer), ['amount' => 100])
            ->assertForbidden();

        $this->actingAs($reportsOnly)
            ->post(route('admin.reports.due-orders.pay', [$customer, $order]), ['amount' => 100])
            ->assertForbidden();

        $this->actingAs($reportsOnly)
            ->post(route('admin.reports.collections.collect'), ['order_ids' => [$order->id]])
            ->assertForbidden();
    }

    // ── C: mutation controls hidden in index/settings/etc. ──────────────

    public function test_product_mutation_controls_hidden_without_edit_permissions(): void
    {
        $this->seedPermissions();
        $product = $this->makeProduct('Gate Test Product');
        $viewer = $this->makeUserWithRole('Catalog Viewer', ['view_products']);

        $this->actingAs($viewer)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertDontSee('/admin/products/create', false)
            ->assertDontSee('/admin/products/'.$product->id.'/edit', false)
            ->assertDontSee('Delete this product?', false)
            ->assertDontSee('Delete selection', false)
            ->assertDontSee('onclick="toggleActive', false)
            ->assertDontSee('onclick="toggleOnline', false);
    }

    public function test_settings_save_forms_hidden_without_update_settings(): void
    {
        $this->seedPermissions();
        $viewer = $this->makeUserWithRole('Settings Reader', ['view_settings']);

        $this->actingAs($viewer)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertDontSee('/admin/settings/branding', false)
            ->assertDontSee('/admin/settings/social-media', false)
            ->assertDontSee('/admin/settings/payments', false);
    }

    public function test_closing_form_hidden_without_close_closing(): void
    {
        $this->seedPermissions();
        $viewer = $this->makeUserWithRole('Closing Reader', ['view_closing']);

        $this->actingAs($viewer)
            ->get(route('admin.closing.index'))
            ->assertOk()
            ->assertDontSee('/admin/closing/close', false);
    }

    public function test_inventory_adjust_hidden_but_export_allowed_for_view_only(): void
    {
        $this->seedPermissions();
        $this->makeProduct('Stock Gate Item');
        $viewer = $this->makeUserWithRole('Inventory Reader', ['view_inventory']);

        $this->actingAs($viewer)
            ->get(route('admin.inventory.index'))
            ->assertOk()
            ->assertSee('/admin/inventory/export', false)
            ->assertDontSee('name="stock_qty"', false)
            ->assertDontSee('Update Stock', false);

        // Export moved to view_inventory — view-only staff can still download.
        $this->actingAs($viewer)
            ->get(route('admin.inventory.export'))
            ->assertOk();
    }

    public function test_staff_and_role_crud_controls_hidden_for_read_only_roles(): void
    {
        $this->seedPermissions();

        $staffReader = $this->makeUserWithRole('Staff Reader', ['view_all_staffs']);
        $this->actingAs($staffReader)
            ->get(route('admin.staffs.index'))
            ->assertOk()
            ->assertDontSee('/admin/staffs/create', false)
            ->assertDontSee('Delete this staff member?', false);

        $roleReader = $this->makeUserWithRole('Role Reader', ['view_staff_roles']);
        $this->actingAs($roleReader)
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertDontSee('/admin/roles/create', false)
            ->assertDontSee('Delete this role?', false);
    }

    public function test_customer_edit_hidden_without_edit_customers(): void
    {
        $this->seedPermissions();
        $customer = User::factory()->create(['is_admin' => false]);
        $reader = $this->makeUserWithRole('Customer Reader', ['view_customers']);

        $this->actingAs($reader)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertDontSee('/admin/customers/'.$customer->id.'/edit', false);
    }

    public function test_purchase_and_supplier_controls_hidden_for_read_only_roles(): void
    {
        $this->seedPermissions();

        $purchaseReader = $this->makeUserWithRole('Purchase Reader', ['view_purchases']);
        $this->actingAs($purchaseReader)
            ->get(route('admin.purchases.index'))
            ->assertOk()
            ->assertDontSee('/admin/purchases/create', false);

        $supplierReader = $this->makeUserWithRole('Supplier Reader', ['view_suppliers']);
        $supplier = Supplier::create(['business_id' => 1, 'name' => 'Gate Supplier']);
        $this->actingAs($supplierReader)
            ->get(route('admin.suppliers.show', $supplier))
            ->assertOk()
            ->assertDontSee('/admin/suppliers/'.$supplier->id.'/edit', false);
    }
}
