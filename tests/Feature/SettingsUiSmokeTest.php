<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsUiSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_renders_for_admin(): void
    {
        $user = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)
            ->get(route('admin.settings.index'))
            ->assertOk();
    }
}
