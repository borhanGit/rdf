<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Admin list pages (products, orders, customers, inventory, purchases,
 * suppliers) swap only their results region on search via inlineSearch:
 * an XHR GET returns the _results partial (no layout), while a normal
 * GET still renders the full page for the no-JS/Enter fallback.
 */
class InlineSearchTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function makeProduct(string $name, array $overrides = []): Product
    {
        $category = Category::firstOrCreate(['name' => 'Inline Cat', 'slug' => 'inline-cat']);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)).'-'.uniqid(),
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

    private function makeOrderFor(string $customerName): Order
    {
        $customer = User::factory()->create(['name' => $customerName, 'is_admin' => false]);

        return Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $customer->id,
            'customer_name' => $customerName,
            'order_type' => Order::TYPE_ONLINE,
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_DUE,
            'subtotal' => 500,
            'total' => 500,
            'paid_amount' => 0,
            'due_amount' => 500,
        ]);
    }

    public function test_products_page_search_returns_partial_and_filters(): void
    {
        $admin = $this->admin();
        $this->makeProduct('Alpha Widget');
        $this->makeProduct('Beta Gadget');

        $this->actingAs($admin)->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('</html>', false);

        $this->actingAs($admin)
            ->get(route('admin.products.index', ['q' => 'Alpha']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertDontSee('</html>', false)
            ->assertSee('Alpha Widget')
            ->assertDontSee('Beta Gadget');

        // Empty query resets to the full list.
        $this->actingAs($admin)
            ->get(route('admin.products.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('Alpha Widget')
            ->assertSee('Beta Gadget');
    }

    public function test_products_status_filter_and_total_badge(): void
    {
        $admin = $this->admin();
        $this->makeProduct('Status Alpha Live', ['is_active' => true, 'online' => true]);
        $this->makeProduct('Status Beta Hidden', ['is_active' => false, 'online' => false]);
        $this->makeProduct('Status Gamma Draft', ['is_active' => true, 'online' => false]);

        // The Status select does a full submit; each value must filter the list.
        $this->actingAs($admin)->get(route('admin.products.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee('Status Alpha Live')
            ->assertSee('Status Gamma Draft')
            ->assertDontSee('Status Beta Hidden');

        $this->actingAs($admin)->get(route('admin.products.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Status Beta Hidden')
            ->assertDontSee('Status Alpha Live')
            ->assertDontSee('Status Gamma Draft');

        $this->actingAs($admin)->get(route('admin.products.index', ['status' => 'online']))
            ->assertOk()
            ->assertSee('Status Alpha Live')
            ->assertDontSee('Status Gamma Draft')
            ->assertDontSee('Status Beta Hidden');

        $this->actingAs($admin)->get(route('admin.products.index', ['status' => 'offline']))
            ->assertOk()
            ->assertSee('Status Gamma Draft')
            ->assertSee('Status Beta Hidden')
            ->assertDontSee('Status Alpha Live');

        // Header badge on the full page + sync token in the AJAX partial
        // (empty test DB → exactly these 3 products).
        $this->actingAs($admin)->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('data-total-for', false);

        $this->actingAs($admin)
            ->get(route('admin.products.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('data-total="3"', false);
    }

    public function test_orders_page_search_returns_partial_and_filters(): void
    {
        $admin = $this->admin();
        $this->makeOrderFor('Ord Alpha Buyer');
        $this->makeOrderFor('Ord Beta Buyer');

        $this->actingAs($admin)->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('</html>', false);

        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['search' => 'Ord Alpha']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertDontSee('</html>', false)
            ->assertSee('Ord Alpha Buyer')
            ->assertDontSee('Ord Beta Buyer');
    }

    public function test_customers_page_search_returns_partial_and_filters(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Cust Alpha', 'is_admin' => false]);
        User::factory()->create(['name' => 'Cust Beta', 'is_admin' => false]);

        $this->actingAs($admin)->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('</html>', false);

        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['q' => 'Cust Alpha']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertDontSee('</html>', false)
            ->assertSee('Cust Alpha')
            ->assertDontSee('Cust Beta');
    }

    public function test_inventory_page_search_returns_partial_and_filters(): void
    {
        $admin = $this->admin();
        $this->makeProduct('Inv Alpha Item');
        $this->makeProduct('Inv Beta Item');

        $this->actingAs($admin)->get(route('admin.inventory.index'))
            ->assertOk()
            ->assertSee('</html>', false);

        $this->actingAs($admin)
            ->get(route('admin.inventory.index', ['q' => 'Inv Alpha']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertDontSee('</html>', false)
            ->assertSee('Inv Alpha Item')
            ->assertDontSee('Inv Beta Item');
    }

    public function test_purchases_page_search_returns_partial_and_filters(): void
    {
        $admin = $this->admin();
        $businessId = Business::forCurrent()->id;

        $alpha = Supplier::create(['business_id' => $businessId, 'name' => 'Alpha Traders', 'phone' => '1']);
        $beta = Supplier::create(['business_id' => $businessId, 'name' => 'Beta Corp', 'phone' => '2']);

        Purchase::create([
            'business_id' => $businessId,
            'supplier_id' => $alpha->id,
            'purchase_number' => 'PO-ALPHA-1',
            'total_amount' => 600,
            'paid_amount' => 0,
            'due_amount' => 600,
            'payment_status' => Purchase::PAYMENT_UNPAID,
            'purchase_date' => now(),
        ]);
        Purchase::create([
            'business_id' => $businessId,
            'supplier_id' => $beta->id,
            'purchase_number' => 'PO-BETA-1',
            'total_amount' => 400,
            'paid_amount' => 0,
            'due_amount' => 400,
            'payment_status' => Purchase::PAYMENT_UNPAID,
            'purchase_date' => now(),
        ]);

        $this->actingAs($admin)->get(route('admin.purchases.index'))
            ->assertOk()
            ->assertSee('</html>', false);

        $this->actingAs($admin)
            ->get(route('admin.purchases.index', ['search' => 'PO-ALPHA']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertDontSee('</html>', false)
            ->assertSee('PO-ALPHA-1')
            ->assertDontSee('PO-BETA-1');
    }

    public function test_suppliers_page_search_returns_partial_and_filters(): void
    {
        $admin = $this->admin();
        $businessId = Business::forCurrent()->id;

        Supplier::create(['business_id' => $businessId, 'name' => 'Alpha Traders', 'phone' => '1']);
        Supplier::create(['business_id' => $businessId, 'name' => 'Beta Corp', 'phone' => '2']);

        $this->actingAs($admin)->get(route('admin.suppliers.index'))
            ->assertOk()
            ->assertSee('</html>', false);

        $this->actingAs($admin)
            ->get(route('admin.suppliers.index', ['q' => 'Alpha']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertDontSee('</html>', false)
            ->assertSee('Alpha Traders')
            ->assertDontSee('Beta Corp');
    }
}
