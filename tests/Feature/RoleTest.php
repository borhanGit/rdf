<?php

namespace Tests\Feature;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_admin_can_view_roles_index(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('Staff Roles');
    }

    public function test_admin_can_create_role_with_permissions(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);

        $this->actingAs($this->admin())
            ->post(route('admin.roles.store'), [
                'name' => 'Cashier',
                'permissions' => ['view_dashboard'],
            ])
            ->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('roles', ['name' => 'Cashier']);
        $this->assertTrue(Role::findByName('Cashier')->hasPermissionTo('view_dashboard'));
    }

    public function test_role_name_must_be_unique(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
        Role::create(['name' => 'Manager']);

        $this->actingAs($this->admin())
            ->post(route('admin.roles.store'), [
                'name' => 'Manager',
                'permissions' => [],
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_admin_can_edit_role(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
        $role = Role::create(['name' => 'Cashier']);

        $this->actingAs($this->admin())
            ->put(route('admin.roles.update', $role), [
                'name' => 'Senior Cashier',
                'permissions' => ['view_dashboard', 'view_orders'],
            ])
            ->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('roles', ['name' => 'Senior Cashier']);
        $role->refresh();
        $this->assertTrue($role->hasPermissionTo('view_orders'));
    }

    public function test_admin_can_delete_role(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
        $role = Role::create(['name' => 'Temp']);

        $this->actingAs($this->admin())
            ->delete(route('admin.roles.destroy', $role))
            ->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_staff_without_permission_is_forbidden(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
        $role = Role::create(['name' => 'Cashier']);
        $user = User::factory()->create(['is_admin' => false]);
        Staff::create(['user_id' => $user->id, 'role_id' => $role->id]);
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('admin.roles.index'))
            ->assertForbidden();
    }
}
