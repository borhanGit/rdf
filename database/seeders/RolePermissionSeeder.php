<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Permissions grouped by UI section. Each entry becomes a Permission row
     * (with a `section` used to group checkboxes in the Roles UI).
     *
     * @var array<string, string[]>
     */
    public const SECTIONS = [
        'Dashboard' => ['view_dashboard'],
        'POS' => ['view_pos', 'make_sale'],
        'Orders' => ['view_orders', 'edit_orders', 'delete_orders'],
        'Products' => ['view_products', 'create_products', 'edit_products', 'delete_products'],
        'Inventory' => ['view_inventory', 'update_inventory'],
        'Reports' => ['view_reports'],
        'SMS' => ['view_sms_logs'],
        'Customers' => ['view_customers', 'edit_customers'],
        'Settings' => ['view_settings', 'update_settings'],
        'Money' => ['view_money', 'add_money', 'withdraw_money', 'add_expense'],
        'Suppliers' => ['view_suppliers', 'create_suppliers', 'edit_suppliers', 'pay_suppliers'],
        'Purchases' => ['view_purchases', 'create_purchases', 'pay_purchases'],
        'Closing' => ['view_closing', 'close_closing'],
        'Staff' => ['view_all_staffs', 'add_staff', 'edit_staff', 'delete_staff'],
        'Staff Roles' => ['view_staff_roles', 'add_staff_role', 'edit_staff_role', 'delete_staff_role'],
    ];

    public function run(): void
    {
        // Reset cached roles/permissions so the new ones are picked up.
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [];

        foreach (self::SECTIONS as $section => $names) {
            foreach ($names as $name) {
                $permissions[] = Permission::firstOrCreate(
                    ['name' => $name, 'guard_name' => 'web'],
                    ['section' => $section],
                );
            }
        }

        // Admin role: full access.
        $adminRole = Role::firstOrCreate(
            ['name' => 'Admin', 'guard_name' => 'web'],
        );
        $adminRole->syncPermissions($permissions);

        // Ensure every existing super-admin has the Admin role.
        User::where('is_admin', true)
            ->get()
            ->each(fn ($user) => $user->assignRole($adminRole));
    }
}
