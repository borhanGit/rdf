<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProfileTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true, 'name' => 'Boss', 'phone' => '01711111111']);
    }

    public function test_admin_can_view_profile_page(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.profile'))
            ->assertOk()
            ->assertSee('My Profile')
            ->assertSee('Boss')
            ->assertSee('01711111111');
    }

    public function test_admin_can_update_profile_without_division_or_district(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Updated Boss',
                'email' => $admin->email,
                'phone' => '01822222222',
            ])
            ->assertRedirect(route('admin.profile'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'name' => 'Updated Boss',
            'phone' => '01822222222',
        ]);
    }

    public function test_admin_profile_rejects_duplicate_email(): void
    {
        $admin = $this->admin();
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => $admin->name,
                'email' => 'taken@example.com',
                'phone' => '01822222222',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_admin_can_upload_profile_photo(): void
    {
        Storage::fake('public');
        config(['media-library.temporary_directory_path' => storage_path('framework/testing/media-temp')]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => $admin->name,
                'email' => $admin->email,
                'phone' => '01822222222',
                'avatar' => UploadedFile::fake()->image('avatar.jpg', 200, 200),
            ])
            ->assertRedirect(route('admin.profile'))
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertNotNull($admin->getFirstMedia('avatar'));
        $this->assertNotNull($admin->avatar_url);
    }

    public function test_admin_password_change_requires_correct_current_password(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'password' => 'old-secret']);

        $this->actingAs($admin)
            ->put(route('admin.profile.password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'new-secret-123',
                'password_confirmation' => 'new-secret-123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('old-secret', $admin->fresh()->password));
    }

    public function test_admin_password_change_succeeds_with_correct_current_password(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'password' => 'old-secret']);

        $this->actingAs($admin)
            ->put(route('admin.profile.password.update'), [
                'current_password' => 'old-secret',
                'password' => 'new-secret-123',
                'password_confirmation' => 'new-secret-123',
            ])
            ->assertRedirect(route('admin.profile'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('new-secret-123', $admin->fresh()->password));
    }
}
