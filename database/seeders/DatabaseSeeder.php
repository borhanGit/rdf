<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Business;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate([
            'email' => 'admin@example.com',
        ], [
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        User::firstOrCreate([
            'email' => 'customer@example.com',
        ], [
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->call(RolePermissionSeeder::class);

        // $categories = collect([
        //     'Electronics', 'Fashion', 'Home & Living', 'Beauty', 'Sports', 'Books',
        // ])->map(fn ($name) => Category::create(['name' => $name, 'slug' => Str::slug($name)]));

        // // Attributes (like ProofSell): size, color
        // $sizeAttr = Attribute::create(['name' => 'Size']);
        // $colorAttr = Attribute::create(['name' => 'Color']);

        // foreach (['S', 'M', 'L', 'XL'] as $size) {
        //     AttributeValue::create(['attribute_id' => $sizeAttr->id, 'value' => $size]);
        // }

        // foreach ([
        //     'Red' => '#e53e3e',
        //     'Blue' => '#3182ce',
        //     'Black' => '#1a202c',
        //     'White' => '#ffffff',
        //     'Green' => '#38a169',
        // ] as $color => $hex) {
        //     AttributeValue::create(['attribute_id' => $colorAttr->id, 'value' => $color, 'color_code' => $hex]);
        // }

        // $products = [
        //     // [name, category, price, sale, stock, threshold]
        //     ['Wireless Bluetooth Headphones', 'Electronics', 49.99, 69.99, 25, 5],
        //     ['Smart Watch Series 5', 'Electronics', 129.99, 159.99, 12, 3],
        //     ['USB-C Fast Charger 65W', 'Electronics', 19.99, null, 80, 10],
        //     ['4K Ultra HD Monitor 27"', 'Electronics', 299.99, 349.99, 4, 5],
        //     ['Cotton T-Shirt (Unisex)', 'Fashion', 14.99, 19.99, 100, 15],
        //     ['Classic Denim Jacket', 'Fashion', 59.99, null, 30, 5],
        //     ['Running Sneakers', 'Sports', 79.99, 99.99, 18, 4],
        //     ['Yoga Mat Premium', 'Sports', 24.99, 29.99, 45, 8],
        //     ['Ceramic Coffee Mug Set', 'Home & Living', 22.99, null, 60, 10],
        //     ['Memory Foam Pillow', 'Home & Living', 34.99, 44.99, 3, 3],
        //     ['Organic Face Serum', 'Beauty', 28.99, 35.99, 40, 6],
        //     ['Vitamin C Moisturizer', 'Beauty', 24.99, null, 55, 8],
        //     ['The Art of Programming', 'Books', 32.99, 39.99, 70, 10],
        //     ['Fiction Bestseller Collection', 'Books', 49.99, null, 22, 5],
        //     ['Stainless Steel Water Bottle', 'Sports', 18.99, 23.99, 90, 12],
        //     ['Laptop Backpack 15.6"', 'Fashion', 39.99, 49.99, 5, 4],
        //     ['Mechanical Keyboard RGB', 'Electronics', 89.99, 109.99, 15, 3],
        //     ['Wireless Mouse Ergonomic', 'Electronics', 29.99, null, 48, 8],
        // ];

        // foreach ($products as [$name, $cat, $price, $sale, $stock, $threshold]) {
        //     $category = $categories->firstWhere('name', $cat);

        //     Product::create([
        //         'category_id' => $category->id,
        //         'name' => $name,
        //         'slug' => Str::slug($name),
        //         'sku' => 'SKU-' . strtoupper(Str::random(8)),
        //         'short_description' => "High quality {$name} at an affordable price.",
        //         'description' => "<p>{$name} — built for quality and value. Fast delivery and easy returns.</p>",
        //         'price' => $price,
        //         'sale_price' => $sale,
        //         'stock_qty' => $stock,
        //         'low_stock_threshold' => $threshold,
        //         'track_stock' => true,
        //         'is_active' => true,
        //     ]);
        // }

        // // A variant product: T-shirt with Size + Color variations
        // $tshirt = Product::where('slug', 'cotton-t-shirt-unisex')->first();

        // $tshirt->update([
        //     'variant_product' => true,
        //     'attributes' => [$sizeAttr->id, $colorAttr->id],
        //     'choice_options' => [
        //         ['attribute_id' => $sizeAttr->id, 'values' => ['S', 'M', 'L', 'XL']],
        //     ],
        //     'colors' => ['#e53e3e', '#3182ce', '#1a202c', '#ffffff'],
        //     'price' => 0,
        //     'stock_qty' => 0,
        // ]);

        // $variantIndex = 0;
        // foreach (['S', 'M', 'L', 'XL'] as $size) {
        //     foreach (['Red' => '#e53e3e', 'Blue' => '#3182ce', 'Black' => '#1a202c', 'White' => '#ffffff'] as $color => $hex) {
        //         $variantIndex++;
        //         $tshirt->variations()->create([
        //             'variant' => "{$color}-{$size}",
        //             'sku' => "TEE-{$size}-" . strtoupper(Str::substr($color, 0, 2)),
        //             'price' => 19.99,
        //             'sale_price' => 14.99,
        //             'qty' => 10,
        //         ]);
        //     }
        // }

        // Setting::set('site_name', 'Single Vendor Shop');
        // Setting::set('site_tagline', 'Quality products at great prices.');
        // Setting::set('shipping_fee', 5);
        // Setting::set('currency', 'USD');
        // Setting::set('payment_methods', 'cod,stripe');

        // Phase 3 (§9.6): seed the single-business profile and opening cash.
        Setting::set('site_name', Setting::get('site_name', 'Single Vendor Shop'));
        Setting::set('opening_cash', 0);

        Business::firstOrCreate(
            ['id' => 1],
            ['name' => Setting::get('site_name', 'Single Vendor Shop')]
        );

        // All 8 divisions + 64 districts of Bangladesh (idempotent).
        $this->call(BangladeshLocationSeeder::class);
    }
}
