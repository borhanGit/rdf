<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Division;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\BangladeshLocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileManagementTest extends TestCase
{
    use RefreshDatabase;

    private function locationIds(): array
    {
        $this->seed(BangladeshLocationSeeder::class);

        $dhaka = Division::where('name', 'Dhaka')->first();
        $gazipur = District::where('division_id', $dhaka->id)->where('name', 'Gazipur')->first();

        return ['division_id' => $dhaka->id, 'district_id' => $gazipur->id];
    }

    public function test_profile_page_renders_with_user_data(): void
    {
        $user = User::factory()->create(['phone' => '01711111111', 'address' => 'House 12, Dhanmondi, Dhaka']);

        $this->actingAs($user)
            ->get(route('account.profile'))
            ->assertOk()
            ->assertSee('Manage Profile')
            ->assertSee('01711111111')
            ->assertSee('House 12, Dhanmondi, Dhaka');
    }

    public function test_user_can_update_profile_including_address(): void
    {
        $location = $this->locationIds();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('account.profile.update'), [
                'name' => 'Updated Name',
                'email' => $user->email,
                'phone' => '01822222222',
                'division_id' => $location['division_id'],
                'district_id' => $location['district_id'],
                'address' => 'Road 5, Uttara, Dhaka',
            ])
            ->assertRedirect(route('account.profile'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'phone' => '01822222222',
            'division_id' => $location['division_id'],
            'district_id' => $location['district_id'],
            'address' => 'Road 5, Uttara, Dhaka',
        ]);
    }

    public function test_division_and_district_are_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('account.profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => '01711111111',
            ])
            ->assertSessionHasErrors(['division_id', 'district_id']);
    }

    public function test_district_must_belong_to_selected_division(): void
    {
        $this->seed(BangladeshLocationSeeder::class);

        $dhaka = Division::where('name', 'Dhaka')->first();
        // A district from a different division
        $sylhetDistrict = District::whereHas('division', fn ($q) => $q->where('name', 'Sylhet'))->first();

        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('account.profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => '01711111111',
                'division_id' => $dhaka->id,
                'district_id' => $sylhetDistrict->id,
            ])
            ->assertSessionHasErrors('district_id');
    }

    public function test_email_must_be_unique(): void
    {
        $location = $this->locationIds();
        $user = User::factory()->create();
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($user)
            ->put(route('account.profile.update'), [
                'name' => $user->name,
                'email' => 'taken@example.com',
                'phone' => '01711111111',
                'division_id' => $location['division_id'],
                'district_id' => $location['district_id'],
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_password_change_requires_correct_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-secret']);

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'new-secret-123',
                'password_confirmation' => 'new-secret-123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('old-secret', $user->fresh()->password));
    }

    public function test_password_change_succeeds_with_correct_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-secret']);

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'old-secret',
                'password' => 'new-secret-123',
                'password_confirmation' => 'new-secret-123',
            ])
            ->assertRedirect(route('account.profile'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('new-secret-123', $user->fresh()->password));
    }

    public function test_new_password_must_be_confirmed(): void
    {
        $user = User::factory()->create(['password' => 'old-secret']);

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'old-secret',
                'password' => 'new-secret-123',
                'password_confirmation' => 'different',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_user_can_upload_profile_photo_from_manage_profile(): void
    {
        Storage::fake('public');
        config(['media-library.temporary_directory_path' => storage_path('framework/testing/media-temp')]);
        $location = $this->locationIds();
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->put(route('account.profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => '01711111111',
                'division_id' => $location['division_id'],
                'district_id' => $location['district_id'],
                'avatar' => UploadedFile::fake()->image('avatar.jpg', 200, 200),
            ]);

        $response->assertRedirect(route('account.profile'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertNotNull($user->getFirstMedia('avatar'));
        $this->assertNotNull($user->avatar_url);

        $this->actingAs($user)
            ->get(route('account.profile'))
            ->assertOk()
            ->assertSee('rounded-full object-cover');
    }

    public function test_profile_and_header_show_star_badge_for_star_customer(): void
    {
        Setting::set('star_customer_enabled', true);
        Setting::set('star_customer_threshold', 500);
        Setting::set('star_customer_discount_type', 'percentage');
        Setting::set('star_customer_discount_value', 10);

        $user = User::factory()->create();
        $paidAt = now()->startOfMonth()->addDays(2);
        Order::create([
            'order_number' => 'ORD-STAR-1',
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'subtotal' => 600,
            'discount' => 0,
            'cod_charge' => 0,
            'total' => 600,
            'paid_amount' => 600,
            'due_amount' => 0,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'status' => Order::STATUS_DELIVERED,
            'order_type' => 'online',
            'source' => 'web',
            'created_at' => $paidAt,
            'updated_at' => $paidAt,
        ]);

        $this->actingAs($user)
            ->get(route('account.profile'))
            ->assertOk()
            ->assertSee('Star customer')
            ->assertSee('Star Customer');
    }
}
