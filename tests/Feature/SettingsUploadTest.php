<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class SettingsUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_logo_is_saved_through_branding_form(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)->post(route('admin.settings.branding.update'), [
            'site_name' => 'Test Shop',
            'site_tagline' => 'tag',
            'currency' => 'USD',
            'logo' => UploadedFile::fake()->image('logo.png'),
        ])->assertRedirect();

        $this->assertStringContainsString('settings/', Setting::get('site_logo'));
        Storage::disk('public')->assertExists(Setting::get('site_logo'));
    }

    public function test_store_contact_fields_are_saved_through_branding_form(): void
    {
        $user = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)->post(route('admin.settings.branding.update'), [
            'site_name' => 'Test Shop',
            'site_tagline' => 'Fresh every day',
            'store_address' => '123 Mirpur, Dhaka',
            'store_phone' => '+880 1700000000',
            'store_email' => 'shop@example.com',
            'currency' => 'BDT',
        ])->assertRedirect();

        $this->assertSame('Fresh every day', Setting::get('site_tagline'));
        $this->assertSame('123 Mirpur, Dhaka', Setting::get('store_address'));
        $this->assertSame('+880 1700000000', Setting::get('store_phone'));
        $this->assertSame('shop@example.com', Setting::get('store_email'));

        $this->actingAs($user)->get(route('admin.settings.index', ['tab' => 'branding']))
            ->assertOk()
            ->assertSee('123 Mirpur, Dhaka')
            ->assertSee('+880 1700000000')
            ->assertSee('shop@example.com');
    }

    public function test_branding_validation_errors_are_flashed(): void
    {
        $user = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)->post(route('admin.settings.branding.update'), [
            'site_name' => '',
            'site_tagline' => str_repeat('x', 501),
            'store_email' => 'not-an-email',
            'currency' => 'BDT',
        ])->assertSessionHasErrors(['site_name', 'site_tagline', 'store_email']);
    }

    public function test_branding_validation_error_summary_is_displayed(): void
    {
        $user = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)->post(route('admin.settings.branding.update'), [
            'site_name' => '',
            'site_tagline' => str_repeat('x', 501),
            'store_email' => 'not-an-email',
            'currency' => 'BDT',
        ]);

        $this->actingAs($user)->get(route('admin.settings.index', ['tab' => 'branding']))
            ->assertOk()
            ->assertSee('Please fix the following')
            ->assertSee('must not be greater than 500 characters', false);
    }

    public function test_long_tagline_up_to_500_chars_is_saved(): void
    {
        $user = User::factory()->create(['is_admin' => true]);
        $tagline = str_repeat('a', 267);

        $this->actingAs($user)->post(route('admin.settings.branding.update'), [
            'site_name' => 'Test Shop',
            'site_tagline' => $tagline,
            'currency' => 'BDT',
        ])->assertRedirect();

        $this->assertSame($tagline, Setting::get('site_tagline'));
    }

    public function test_banner_is_saved_through_banner_form(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)->post(route('admin.settings.banners.store'), [
            'name' => 'Summer Sale',
            'url' => 'https://example.com/sale',
            'image' => UploadedFile::fake()->image('slide.png'),
        ])->assertRedirect();

        $banners = json_decode(Setting::get('hero_slides'), true);
        $this->assertCount(1, $banners);
        $this->assertEquals('Summer Sale', $banners[0]['name']);
        $this->assertEquals('https://example.com/sale', $banners[0]['url']);

        // Banner image is stored via Spatie Media Library; `image` holds the media id.
        $this->assertNotEmpty($banners[0]['image']);
        $media = Media::find($banners[0]['image']);
        $this->assertNotNull($media);
        Storage::disk('public')->assertExists($media->id.'/'.$media->file_name);
    }
}
