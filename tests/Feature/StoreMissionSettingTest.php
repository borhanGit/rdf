<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreMissionSettingTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_store_profile_page_shows_store_mission_field_after_tagline(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Store Mission')
            ->assertSee('Site Tagline');

        $html = $response->getContent();
        $this->assertLessThan(
            strpos($html, 'Store Mission'),
            strpos($html, 'Site Tagline'),
            'Store Mission should appear after Site Tagline'
        );
    }

    public function test_store_mission_is_saved_through_branding_update(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.settings.branding.update'), [
                'site_name' => 'My Store',
                'site_tagline' => 'A short tagline',
                'store_mission' => 'To deliver quality products at honest prices',
                'currency' => 'BDT',
            ])
            ->assertRedirect(route('admin.settings.index', ['tab' => 'branding']));

        $this->assertSame(
            'To deliver quality products at honest prices',
            Setting::get('store_mission')
        );
    }

    public function test_store_mission_rejects_values_over_500_characters(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.settings.index'))
            ->post(route('admin.settings.branding.update'), [
                'site_name' => 'My Store',
                'site_tagline' => 'A short tagline',
                'store_mission' => str_repeat('a', 501),
                'currency' => 'BDT',
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors('store_mission');

        $this->assertSame('', (string) Setting::get('store_mission', ''));
    }

    public function test_store_mission_shows_on_storefront_home_after_tagline(): void
    {
        Setting::set('site_tagline', 'Fresh every day');
        Setting::set('store_mission', 'Quality you can trust');

        $html = $this->get(route('home'))
            ->assertOk()
            ->assertSee('Fresh every day')
            ->assertSee('Quality you can trust')
            ->getContent();

        $this->assertLessThan(
            strpos($html, 'Quality you can trust'),
            strpos($html, 'Fresh every day'),
            'Store mission should render after the tagline on the storefront home page'
        );
    }
}
