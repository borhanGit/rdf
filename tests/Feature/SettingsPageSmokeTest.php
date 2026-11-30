<?php

namespace Tests\Feature;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SettingsPageSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_renders(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Branding')
            ->assertSee('Payment Methods');
    }

    public function test_admin_sees_roles_tab_in_settings(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Roles & Permissions')
            ->assertSee(route('admin.roles.create'));
    }

    public function test_staff_without_permission_does_not_see_roles_tab(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
        $role = Role::create(['name' => 'Cashier']);
        $role->syncPermissions(['view_settings']);
        $user = User::factory()->create(['is_admin' => false]);
        Staff::create(['user_id' => $user->id, 'role_id' => $role->id]);
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertDontSee('Roles & Permissions');
    }
}
