<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class TodaysDealSectionTest extends TestCase
{
    use RefreshDatabase;

    private function makeDealProduct(): Product
    {
        $category = Category::create([
            'name' => 'Deal Cat',
            'slug' => 'deal-cat-'.uniqid(),
            'is_active' => true,
        ]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Deal Item',
            'slug' => 'deal-item-'.uniqid(),
            'price' => 100,
            'sale_price' => 100,
            'buying_price' => 50,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
            'stock_qty' => 50,
            'is_active' => true,
            'online' => true,
            'todays_deal' => true,
        ]);
    }

    private function storeBanner(bool $active = true, ?string $link = null): void
    {
        Storage::fake('public');
        $setting = Setting::firstOrCreate(['key' => 'todays_deal_banner'], ['value' => '']);
        $media = $setting->addMedia(UploadedFile::fake()->image('deal.jpg', 200, 120))
            ->toMediaCollection('slides');
        Setting::set('todays_deal_banner', json_encode([
            'image' => $media->id,
            'active' => $active,
            'link' => $link ?? '',
        ]));
    }

    public function test_section_hidden_when_no_banner(): void
    {
        $this->makeDealProduct();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee("Today's Deal", false);
    }

    public function test_section_hidden_when_banner_inactive(): void
    {
        $this->makeDealProduct();
        $this->storeBanner(active: false);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee("Today's Deal", false);
    }

    public function test_section_hidden_when_no_deal_products(): void
    {
        $this->storeBanner(active: true);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee("Today's Deal", false);
    }

    public function test_section_shows_when_active_banner_and_deal_products(): void
    {
        $product = $this->makeDealProduct();
        $this->storeBanner(active: true, link: 'https://example.com/deal');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee("Today's Deal", false)
            ->assertSee($product->name)
            ->assertSee('https://example.com/deal');
    }

    public function test_admin_can_save_todays_deal_banner(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)
            ->post(route('admin.settings.todays-deal.update'), [
                'image' => UploadedFile::fake()->image('deal.jpg', 200, 120),
                'active' => '1',
                'link' => 'https://example.com/deal',
            ])
            ->assertRedirect(route('admin.settings.index', ['tab' => 'deal']));

        $banner = json_decode(Setting::get('todays_deal_banner'), true);
        $this->assertNotNull($banner['image']);
        $this->assertTrue($banner['active']);
        $this->assertSame('https://example.com/deal', $banner['link']);
        $this->assertNotNull(Media::find($banner['image']));
    }

    public function test_admin_can_remove_todays_deal_banner(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['is_admin' => true]);
        $this->storeBanner(active: true);
        $banner = json_decode(Setting::get('todays_deal_banner'), true);
        $mediaId = $banner['image'];

        $this->actingAs($user)
            ->delete(route('admin.settings.todays-deal.destroy'))
            ->assertRedirect(route('admin.settings.index', ['tab' => 'deal']));

        $this->assertSame('', Setting::get('todays_deal_banner', ''));
        $this->assertNull(Media::find($mediaId), 'Banner media should be deleted on removal');
    }

    public function test_updating_banner_replaces_previous_media(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['is_admin' => true]);
        $this->storeBanner(active: true);
        $first = json_decode(Setting::get('todays_deal_banner'), true);
        $firstMediaId = $first['image'];

        $this->actingAs($user)
            ->post(route('admin.settings.todays-deal.update'), [
                'image' => UploadedFile::fake()->image('deal2.jpg', 200, 120),
                'active' => '1',
            ])
            ->assertRedirect();

        $second = json_decode(Setting::get('todays_deal_banner'), true);
        $this->assertNotSame($firstMediaId, $second['image']);
        $this->assertNull(Media::find($firstMediaId), 'Old banner media should be removed');
        $this->assertNotNull(Media::find($second['image']));
    }
}
