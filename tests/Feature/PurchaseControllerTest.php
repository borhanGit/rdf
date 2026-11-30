<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MoneyTransaction;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseControllerTest extends TestCase
{
    use RefreshDatabase;

    private function product(): Product
    {
        $category = Category::create(['name' => 'Purchase Cat', 'slug' => 'purchase-cat-'.uniqid(), 'is_active' => true]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Bulk Item',
            'slug' => 'bulk-item-'.uniqid(),
            'price' => 150,
            'sale_price' => 150,
            'buying_price' => 100,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
            'stock_qty' => 10,
        ]);
    }

    public function test_store_accepts_items_without_product_stock_id(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = $this->product();

        $this->actingAs($admin)
            ->from(route('admin.purchases.create'))
            ->post(route('admin.purchases.store'), [
                'type' => 'normal',
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => 50,
                    'unit_cost' => 60,
                ]],
                'paid_amount' => 2500,
            ])
            ->assertRedirect();

        $purchase = Purchase::latest('id')->first();
        $this->assertNotNull($purchase);
        $this->assertSame(3000.0, (float) $purchase->total_amount);
        $this->assertSame(2500.0, (float) $purchase->paid_amount);
        $this->assertSame(500.0, (float) $purchase->due_amount);
        $this->assertSame(Purchase::PAYMENT_PARTIAL, $purchase->payment_status);

        $this->assertDatabaseHas('purchase_items', [
            'purchase_id' => $purchase->id,
            'product_id' => $product->id,
            'product_stock_id' => null,
            'quantity' => 50.0,
            'unit_cost' => 60.0,
        ]);

        $this->assertSame(1, MoneyTransaction::where('type', MoneyTransaction::TYPE_PURCHASE_PAYMENT)->count());

        // Business Rule §1.5.5: purchases are a supplier-ledger event and do
        // NOT touch inventory — stock stays as it was (was 10, bought 50).
        $this->assertSame(10.0, (float) $product->fresh()->stock_qty);
    }

    public function test_create_page_renders_with_products_and_cash_option(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.purchases.create'))
            ->assertOk()
            ->assertSee('Cash purchase')
            ->assertSee('purchaseForm');
    }

    public function test_store_persists_per_line_unit_and_show_page_displays_it(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = $this->product();

        $this->actingAs($admin)
            ->from(route('admin.purchases.create'))
            ->post(route('admin.purchases.store'), [
                'type' => 'normal',
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => 20,
                    'unit' => 'kg',
                    'unit_cost' => 125,
                ]],
                'paid_amount' => 2500,
            ])
            ->assertRedirect();

        $purchase = Purchase::latest('id')->first();
        $this->assertNotNull($purchase);

        // The unit collected in the create form must be persisted per line.
        $this->assertDatabaseHas('purchase_items', [
            'purchase_id' => $purchase->id,
            'product_id' => $product->id,
            'quantity' => 20.0,
            'unit' => 'kg',
            'unit_cost' => 125.0,
        ]);

        // Show page renders "20 kg" instead of a bare quantity.
        $this->actingAs($admin)
            ->get(route('admin.purchases.show', $purchase))
            ->assertOk()
            ->assertSee('20 kg');
    }

    public function test_store_rejects_invalid_unit_values(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = $this->product();

        $this->actingAs($admin)
            ->from(route('admin.purchases.create'))
            ->post(route('admin.purchases.store'), [
                'type' => 'normal',
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => 5,
                    'unit' => 'gallon',
                    'unit_cost' => 100,
                ]],
            ])
            ->assertSessionHasErrors(['items.0.unit']);
    }

    public function test_store_accepts_custom_items_without_product_id(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->from(route('admin.purchases.create'))
            ->post(route('admin.purchases.store'), [
                'type' => 'custom',
                'items' => [[
                    'product_name' => 'Sugar',
                    'quantity' => 5,
                    'unit' => 'kg',
                    'unit_cost' => 80,
                ]],
                'paid_amount' => 400,
            ])
            ->assertRedirect();

        $purchase = Purchase::latest('id')->first();
        $this->assertNotNull($purchase);
        $this->assertSame('custom', $purchase->type);
        $this->assertSame(400.0, (float) $purchase->total_amount);

        $this->assertDatabaseHas('purchase_items', [
            'purchase_id' => $purchase->id,
            'product_id' => null,
            'product_name' => 'Sugar',
            'quantity' => 5.0,
            'unit' => 'kg',
            'unit_cost' => 80.0,
        ]);
    }

    public function test_store_rejects_custom_item_without_name(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->from(route('admin.purchases.create'))
            ->post(route('admin.purchases.store'), [
                'type' => 'custom',
                'items' => [[
                    'quantity' => 5,
                    'unit' => 'kg',
                    'unit_cost' => 80,
                ]],
            ])
            ->assertSessionHasErrors(['items.0.product_name']);
    }
}
