<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Supplier;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5 regression: suppliers index totals stay correct after the N+1 fix,
 * and OrderService::setStock clamps at 0 and respects track_stock.
 */
class StockAndSupplierTotalsTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $overrides = []): Product
    {
        $category = Category::create([
            'name' => 'Phase5 Cat',
            'slug' => 'phase5-cat-'.uniqid(),
            'is_active' => true,
        ]);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Phase5 Item',
            'slug' => 'phase5-item-'.uniqid(),
            'price' => 150,
            'sale_price' => 150,
            'buying_price' => 100,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
            'stock_qty' => 10,
        ], $overrides));
    }

    public function test_suppliers_index_reports_correct_payable_totals(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'phase5-admin@test.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        $withDue = Supplier::create(['business_id' => Business::forCurrent()->id, 'name' => 'B Supplier', 'phone' => '1']);
        $settled = Supplier::create(['business_id' => Business::forCurrent()->id, 'name' => 'A Supplier', 'phone' => '2']);

        app(PurchaseService::class)->createFromItems(
            $withDue->id,
            [['product' => $this->product(), 'product_stock' => null, 'quantity' => 5, 'unit_cost' => 100]],
            100 // total 500, paid 100 → due 400
        );

        app(PurchaseService::class)->createFromItems(
            $settled->id,
            [['product' => $this->product(), 'product_stock' => null, 'quantity' => 2, 'unit_cost' => 50]],
            100 // fully paid → due 0
        );

        $response = $this->actingAs($admin)->get(route('admin.suppliers.index'));

        $response->assertOk();

        $suppliers = $response->viewData('suppliers');
        $this->assertSame(2, $suppliers->count());

        $payables = $suppliers->pluck('payable', 'name');
        $this->assertSame(400.0, (float) $payables['B Supplier']);
        $this->assertSame(0.0, (float) $payables['A Supplier']);
        $this->assertSame(400.0, (float) $response->viewData('totalPayable'));
    }

    public function test_set_stock_sets_absolute_quantity_for_tracked_product(): void
    {
        $product = $this->product();

        app(OrderService::class)->setStock($product, 42);

        $this->assertSame(42.0, (float) $product->fresh()->stock_qty);
    }

    public function test_set_stock_clamps_negative_to_zero(): void
    {
        $product = $this->product();

        app(OrderService::class)->setStock($product, -5);

        $this->assertSame(0.0, (float) $product->fresh()->stock_qty);
    }

    public function test_set_stock_ignores_untracked_products(): void
    {
        $product = $this->product(['track_stock' => false]);

        app(OrderService::class)->setStock($product, 99);

        // Untracked stock stays untouched.
        $this->assertSame(10.0, (float) $product->fresh()->stock_qty);
    }

    public function test_set_stock_updates_variation_quantity(): void
    {
        $product = $this->product(['variant_product' => true]);

        $variation = ProductStock::create([
            'product_id' => $product->id,
            'variant' => 'Red-S',
            'sku' => 'P5-RED-S-'.uniqid(),
            'qty' => 5,
            'buying_price' => 100,
            'effective_price' => 150,
        ]);

        app(OrderService::class)->setStock($product, 77, $variation);

        $this->assertSame(77.0, (float) $variation->fresh()->qty);
        // Parent product qty is not touched for variant products.
        $this->assertSame(10.0, (float) $product->fresh()->stock_qty);
    }
}
