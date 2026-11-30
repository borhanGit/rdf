<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\MoneyTransaction;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\MoneyService;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

class PurchaseServiceTest extends TestCase
{
    use RefreshDatabase;

    private function product(float $buying = 100): Product
    {
        $category = Category::create(['name' => 'Buy Cat', 'slug' => 'buy-cat-'.uniqid(), 'is_active' => true]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Test Item',
            'slug' => 'test-item-'.uniqid(),
            'price' => 150,
            'sale_price' => 150,
            'buying_price' => $buying,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
            'stock_qty' => 10,
        ]);
    }

    public function test_create_from_items_records_only_paid_portion_in_cash(): void
    {
        $money = app(MoneyService::class);
        $money->record(MoneyTransaction::TYPE_OPENING_CASH, 5000, Carbon::yesterday());

        $purchase = app(PurchaseService::class)->createFromItems(
            null,
            [['product' => $this->product(), 'product_stock' => null, 'quantity' => 10, 'unit_cost' => 100]],
            500, // total 1000, only 500 paid
        );

        $this->assertSame(1000.0, (float) $purchase->total_amount);
        $this->assertSame(500.0, (float) $purchase->paid_amount);
        $this->assertSame(500.0, (float) $purchase->due_amount);
        $this->assertSame(Purchase::PAYMENT_PARTIAL, $purchase->payment_status);

        $payment = MoneyTransaction::where('type', MoneyTransaction::TYPE_PURCHASE_PAYMENT)->first();
        $this->assertNotNull($payment);
        $this->assertSame(500.0, (float) $payment->amount);
        $this->assertSame(MoneyTransaction::DIRECTION_OUT, $payment->direction);

        // 5000 - 500 = 4500; purchased 1000-worth of goods did NOT touch cash.
        $this->assertSame(4500.0, $money->availableCash());
    }

    public function test_pay_supplier_sets_status_and_records_supplier_payment(): void
    {
        $money = app(MoneyService::class);
        $money->record(MoneyTransaction::TYPE_OPENING_CASH, 5000, Carbon::yesterday());

        $supplier = Supplier::create(['business_id' => Business::forCurrent()->id, 'name' => 'Acme', 'phone' => '123']);

        $purchase = app(PurchaseService::class)->createFromItems(
            $supplier->id,
            [['product' => $this->product(), 'product_stock' => null, 'quantity' => 5, 'unit_cost' => 100]],
            0,
        );
        $this->assertSame(Purchase::PAYMENT_UNPAID, $purchase->payment_status);

        $settled = app(PurchaseService::class)->paySupplier($purchase, 300);

        $this->assertSame(Purchase::PAYMENT_PARTIAL, $settled->payment_status);
        $this->assertSame(200.0, (float) $settled->due_amount);

        $this->assertSame(300.0, (float) MoneyTransaction::where('type', MoneyTransaction::TYPE_SUPPLIER_PAYMENT)->sum('amount'));

        $fully = app(PurchaseService::class)->paySupplier($settled, 200);
        $this->assertSame(Purchase::PAYMENT_PAID, $fully->payment_status);
        $this->assertSame(0.0, (float) $fully->due_amount);

        $this->assertSame(500.0, (float) MoneyTransaction::where('type', MoneyTransaction::TYPE_SUPPLIER_PAYMENT)->sum('amount'));
    }

    public function test_pay_supplier_across_distributes_oldest_first(): void
    {
        $old = app(PurchaseService::class)->createFromItems(
            null,
            [['product' => $this->product(), 'product_stock' => null, 'quantity' => 2, 'unit_cost' => 100]],
            0,
            Carbon::parse('2024-01-01'),
        );
        $new = app(PurchaseService::class)->createFromItems(
            null,
            [['product' => $this->product(), 'product_stock' => null, 'quantity' => 3, 'unit_cost' => 100]],
            0,
            Carbon::parse('2024-02-01'),
        );

        $service = app(PurchaseService::class);
        $result = $service->paySupplierAcross(new Collection([$old, $new]), 350);

        $this->assertCount(2, $result);
        $this->assertSame(0.0, (float) $old->fresh()->due_amount);
        $this->assertSame(150.0, (float) $new->fresh()->due_amount);
        $this->assertSame(350.0, (float) MoneyTransaction::where('type', MoneyTransaction::TYPE_SUPPLIER_PAYMENT)->sum('amount'));
    }
}
