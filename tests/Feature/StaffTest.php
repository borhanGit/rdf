<?php

namespace Tests\Feature;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function seedRole(): Role
    {
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);

        return Role::create(['name' => 'Cashier']);
    }

    public function test_admin_can_view_staff_index(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.staffs.index'))
            ->assertOk()
            ->assertSee('Staff');
    }

    public function test_admin_can_create_staff(): void
    {
        $role = $this->seedRole();

        $this->actingAs($this->admin())
            ->post(route('admin.staffs.store'), [
                'name' => 'Rina',
                'email' => 'rina@example.com',
                'phone' => '01712345678',
                'role_id' => $role->id,
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertRedirect(route('admin.staffs.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['email' => 'rina@example.com', 'is_admin' => false]);
        $this->assertDatabaseHas('staff', ['role_id' => $role->id]);
        $this->assertTrue(User::where('email', 'rina@example.com')->first()->hasRole('Cashier'));
    }

    public function test_staff_email_must_be_unique(): void
    {
        $role = $this->seedRole();
        User::factory()->create(['email' => 'dup@example.com']);

        $this->actingAs($this->admin())
            ->post(route('admin.staffs.store'), [
                'name' => 'X',
                'email' => 'dup@example.com',
                'phone' => '01712345678',
                'role_id' => $role->id,
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_admin_can_edit_staff(): void
    {
        $role = $this->seedRole();
        $user = User::factory()->create(['is_admin' => false]);
        $staff = Staff::create(['user_id' => $user->id, 'role_id' => $role->id]);
        $user->assignRole($role);

        $role2 = Role::create(['name' => 'Manager']);

        $this->actingAs($this->admin())
            ->put(route('admin.staffs.update', $staff), [
                'name' => 'Rina Updated',
                'email' => $user->email,
                'phone' => '01999999999',
                'role_id' => $role2->id,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.staffs.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Rina Updated']);
        $staff->refresh();
        $this->assertEquals($role2->id, $staff->role_id);
        $this->assertTrue($user->fresh()->hasRole('Manager'));
    }

    public function test_admin_can_delete_staff(): void
    {
        $role = $this->seedRole();
        $user = User::factory()->create(['is_admin' => false]);
        $staff = Staff::create(['user_id' => $user->id, 'role_id' => $role->id]);

        $this->actingAs($this->admin())
            ->delete(route('admin.staffs.destroy', $staff))
            ->assertRedirect(route('admin.staffs.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('staff', ['id' => $staff->id]);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_staff_without_permission_is_forbidden(): void
    {
        $role = Role::create(['name' => 'Cashier']);
        $user = User::factory()->create(['is_admin' => false]);
        Staff::create(['user_id' => $user->id, 'role_id' => $role->id]);
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('admin.staffs.index'))
            ->assertForbidden();
    }
}
