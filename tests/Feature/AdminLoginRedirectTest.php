<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminLoginRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_is_redirected_to_admin_panel_after_login(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'is_admin' => true,
        ]);

        $this->post(route('login.attempt'), [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_customer_is_redirected_to_storefront_after_login(): void
    {
        $customer = User::factory()->create([
            'email' => 'cust@example.com',
            'password' => Hash::make('password123'),
            'is_admin' => false,
        ]);

        $this->post(route('login.attempt'), [
            'email' => 'cust@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('home'));
    }

    public function test_admin_cannot_access_customer_account_area(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('account.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_cannot_update_customer_profile_or_password(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->put(route('account.profile.update'), ['name' => 'Hacked'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('account.password.update'), ['password' => 'newpassword'])
            ->assertForbidden();

        $this->assertNotSame('Hacked', $admin->fresh()->name);
    }

    public function test_admin_cannot_use_storefront_cart_or_checkout(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->get(route('cart.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('cart.add'), ['product_id' => 1])->assertForbidden();
        $this->actingAs($admin)->get(route('checkout.index'))->assertForbidden();
    }
}
