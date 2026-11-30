<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\District;
use App\Models\Division;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\CartService;
use Database\Seeders\BangladeshLocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutDeliveryChargeTest extends TestCase
{
    use RefreshDatabase;

    private function seedLocations(): void
    {
        $this->seed(BangladeshLocationSeeder::class);
    }

    private function product(): Product
    {
        $category = Category::create(['name' => 'Ship Cat', 'slug' => 'ship-cat-'.uniqid(), 'is_active' => true]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Shippable Item',
            'slug' => 'shippable-item-'.uniqid(),
            'price' => 500,
            'sale_price' => 500,
            'buying_price' => 300,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
            'stock_qty' => 100,
            'is_active' => true,
        ]);
    }

    private function districtId(string $divisionName, string $districtName): int
    {
        return District::where('name', $districtName)
            ->whereHas('division', fn ($q) => $q->where('name', $divisionName))
            ->value('id');
    }

    private function placeOrderPayload(int $divisionId, int $districtId): array
    {
        return [
            'customer_name' => 'Test Customer',
            'customer_email' => 'cust@example.com',
            'customer_phone' => '01711111111',
            'division_id' => $divisionId,
            'district_id' => $districtId,
            'shipping_address' => 'House 12, Road 5',
            'payment_method' => 'cod',
        ];
    }

    public function test_inside_dhaka_district_gets_inside_charge(): void
    {
        $this->seedLocations();
        Setting::set('cod_charge_inside', 60);
        Setting::set('cod_charge_outside', 130);

        $product = $this->product();
        app(CartService::class)->add($product->id, 2); // subtotal 1000

        $response = $this->post(route('checkout.place-order'), $this->placeOrderPayload(
            Division::where('name', 'Dhaka')->value('id'),
            $this->districtId('Dhaka', 'Dhaka'),
        ));

        $order = Order::latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame(60.0, (float) $order->cod_charge);
        $this->assertSame(1060.0, (float) $order->total);
        $this->assertSame('inside', $order->delivery_area);
    }

    public function test_dhaka_division_district_other_than_dhaka_gets_outside_charge(): void
    {
        $this->seedLocations();
        Setting::set('cod_charge_inside', 60);
        Setting::set('cod_charge_outside', 130);

        $product = $this->product();
        app(CartService::class)->add($product->id, 2); // subtotal 1000

        $response = $this->post(route('checkout.place-order'), $this->placeOrderPayload(
            Division::where('name', 'Dhaka')->value('id'),
            $this->districtId('Dhaka', 'Gazipur'),
        ));

        $order = Order::latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame(130.0, (float) $order->cod_charge);
        $this->assertSame(630.0, (float) $order->total);
        $this->assertSame('outside', $order->delivery_area);
    }

    public function test_outside_dhaka_district_gets_outside_charge(): void
    {
        $this->seedLocations();
        Setting::set('cod_charge_inside', 60);
        Setting::set('cod_charge_outside', 130);

        $product = $this->product();
        app(CartService::class)->add($product->id, 1); // subtotal 500

        $this->post(route('checkout.place-order'), $this->placeOrderPayload(
            Division::where('name', 'Chattogram')->value('id'),
            $this->districtId('Chattogram', 'Cumilla'),
        ));

        this->assertNotNull($order);
        $this->assertSame(130.0, (float) $order->cod_charge);
        $this->assertSame(630.0, (float) $order->total);
        $this->assertSame('outside', $order->delivery_area);
    }

    public function test_guest_can_order_without_account(): void
    {
        $this->seedLocations();
        Setting::set('cod_charge_outside', 130);

        $product = $this->product();
        app(CartService::class)->add($product->id, 1);

        // No actingAs — guest checkout
        $this->post(route('checkout.place-order'), $this->placeOrderPayload(
            Division::where('name', 'Sylhet')->value('id'),
            $this->districtId('Sylhet', 'Sylhet'),
        ))->assertRedirect();

        $order = Order::latest('id')->first();
        $this->assertNull($order->user_id);
        $this->assertSame(130.0, (float) $order->cod_charge);
    }

    public function test_division_and_district_are_required(): void
    {
        $this->seedLocations();
        $product = $this->product();
        app(CartService::class)->add($product->id, 1);

        $payload = $this->placeOrderPayload(0, 0);
        unset($payload['division_id'], $payload['district_id']);

        $this->from(route('checkout.index'))
            ->post(route('checkout.place-order'), $payload)
            ->assertSessionHasErrors(['division_id', 'district_id']);

        $this->assertSame(0, Order::count());
    }

    public function test_district_must_belong_to_selected_division(): void
    {
        $this->seedLocations();
        $product = $this->product();
        app(CartService::class)->add($product->id, 1);

        $dhakaDivision = Division::where('name', 'Dhaka')->value('id');
        $sylhetDistrict = $this->districtId('Sylhet', 'Sylhet');

        $this->post(route('checkout.place-order'), $this->placeOrderPayload($dhakaDivision, $sylhetDistrict))
            ->assertSessionHasErrors('district_id');

        $this->assertSame(0, Order::count());
    }

    public function test_checkout_page_renders_with_district_dropdowns(): void
    {
        $this->seedLocations();
        $user = User::factory()->create();
        $product = $this->product();
        app(CartService::class)->add($product->id, 1);

        $this->actingAs($user)
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Division')
            ->assertSee('District')
            ->assertSee('Gazipur');
    }

    public function test_checkout_prefills_saved_district_in_alpine_state(): void
    {
        // Regression: the district <select> is bound to Alpine via x-model, so the
        // saved district must be seeded into the x-data initializer. Otherwise Alpine
        // resets districtVal to '' on load and the user's saved district is lost even
        // though the division (which has no x-model) is preserved.
        $this->seedLocations();
        $product = $this->product();
        app(CartService::class)->add($product->id, 1);

        $divisionId = Division::where('name', 'Chattogram')->value('id');
        $districtId = $this->districtId('Chattogram', 'Chattogram');
        $user = User::factory()->create([
            'division_id' => $divisionId,
            'district_id' => $districtId,
        ]);

        $this->actingAs($user)
            ->get(route('checkout.index'))
            ->assertOk()
            // The Alpine x-model initializer must carry the saved district id,
            // otherwise Alpine resets the dropdown to the placeholder on load.
            ->assertSee("districtVal: '{$districtId}'", false)
            // The server-rendered option for the saved district is selected.
            ->assertSee("data-division=\"{$divisionId}\" selected>Chattogram", false);
    }
}
