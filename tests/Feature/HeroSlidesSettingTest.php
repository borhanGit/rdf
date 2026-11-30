<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class HeroSlidesSettingTest extends TestCase
{
    use RefreshDatabase;

    private function createBanner(string $name, string $file, User $user): string
    {
        $this->actingAs($user)->post(route('admin.settings.banners.store'), [
            'name' => $name,
            'url' => 'https://example.com/'.$name,
            'image' => UploadedFile::fake()->image($file, 200, 120),
        ]);

        $banners = json_decode(Setting::get('hero_slides'), true);

        return end($banners)['id'];
    }

    public function test_empty_banners_fall_back_to_defaults_on_storefront(): void
    {
        Setting::set('hero_slides', '[]');

        $this->get(route('home'))
            ->assertOk();
    }

    public function test_legacy_banners_without_id_are_migrated_and_render(): void
    {
        // Banner created with the old structure (no `id`, no `name`).
        Setting::set('hero_slides', json_encode([[
            'image' => 1,
            'tag' => 'Sale',
            'title' => 'Old Banner',
            'subtitle' => '',
            'cta_url' => '/shop',
            'background' => 'bg-slate-900',
        ]]));

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.settings.index'))
            ->assertOk();

        $stored = json_decode(Setting::get('hero_slides'), true);
        $this->assertArrayHasKey('id', $stored[0], 'Legacy banner should be migrated with an id');
        $this->assertArrayHasKey('name', $stored[0]);
    }

    public function test_banner_image_renders_on_homepage(): void
    {
        Storage::fake('public');

        $setting = Setting::firstOrCreate(['key' => 'hero_slides'], ['value' => '[]']);
        $media = $setting->addMedia(UploadedFile::fake()->image('banner.jpg', 200, 120))
            ->toMediaCollection('slides');

        Setting::set('hero_slides', json_encode([[
            'id' => 'b1',
            'name' => 'Summer Sale',
            'url' => 'https://example.com/sale',
            'image' => $media->id,
        ]]));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Summer Sale')
            ->assertSee($media->file_name);
    }

    public function test_reload_shows_banner_previews(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['is_admin' => true]);
        $setting = Setting::firstOrCreate(['key' => 'hero_slides'], ['value' => '[]']);
        $media = $setting->addMedia(UploadedFile::fake()->image('banner.jpg', 200, 120))
            ->toMediaCollection('slides');
        Setting::set('hero_slides', json_encode([[
            'id' => 'b1',
            'name' => 'Summer Sale',
            'url' => 'https://example.com/sale',
            'image' => $media->id,
        ]]));

        $this->actingAs($user)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Summer Sale')
            ->assertSee($media->file_name);
    }

    public function test_removing_a_banner_deletes_its_media(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['is_admin' => true]);

        $firstId = $this->createBanner('One', 'one.jpg', $user);
        $secondId = $this->createBanner('Two', 'two.jpg', $user);

        $banners = json_decode(Setting::get('hero_slides'), true);
        $secondMediaId = collect($banners)->firstWhere('id', $secondId)['image'];

        $this->actingAs($user)->delete(route('admin.settings.banners.destroy', $secondId))
            ->assertRedirect();

        $remaining = json_decode(Setting::get('hero_slides'), true);
        $this->assertCount(1, $remaining, 'Only the remaining banner should be stored');
        $this->assertSame($firstId, $remaining[0]['id']);
        $this->assertNotNull(Media::find($remaining[0]['image']), 'Remaining banner media should be preserved');
        $this->assertNull(Media::find($secondMediaId), 'Removed banner media should be deleted');
    }
}
