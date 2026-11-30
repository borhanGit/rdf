<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Category;
use App\Models\Expense;
use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use App\Services\MoneyService;
use App\Services\OrderService;
use App\Services\PurchaseService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@example.com')->first();
        if (! $admin) {
            $this->command?->error('Run DatabaseSeeder first (admin user missing).');

            return;
        }

        $business = Business::forCurrent();
        $money = app(MoneyService::class);

        Setting::set('opening_cash', 5000);
        $money->record(MoneyTransaction::TYPE_OPENING_CASH, 5000, Carbon::parse('2026-07-31'));

        // ── Categories ──────────────────────────────────────────
        $mobile = Category::firstOrCreate(['slug' => 'mobile-phones'], ['name' => 'Mobile Phones', 'is_active' => true]);
        $electronics = Category::firstOrCreate(['slug' => 'electronics'], ['name' => 'Electronics', 'is_active' => true]);
        $grocery = Category::firstOrCreate(['slug' => 'grocery'], ['name' => 'Grocery', 'is_active' => true]);

        // ── Products ────────────────────────────────────────────
        $products = [
            $this->product($mobile, 'Samsung Galaxy A15', 18500, 12000, 50),
            $this->product($mobile, 'iPhone 15', 85000, 72000, 15),
            $this->product($electronics, 'USB-C Charger 65W', 1500, 800, 120),
            $this->product($electronics, 'Bluetooth Earbuds', 2500, 1400, 80),
            $this->product($grocery, 'Rice (5kg)', 650, 480, 200),
            $this->product($grocery, 'Cooking Oil (1L)', 220, 160, 150),
        ];

        [$galaxy, $iphone, $charger, $earbuds, $rice, $oil] = $products;

        // ── Supplier ────────────────────────────────────────────
        $supplier = Supplier::firstOrCreate(
            ['business_id' => $business->id, 'name' => 'Dhaka Electronics Wholesale'],
            ['phone' => '01711000000']
        );

        // ════════════════════════════════════════════════════════════
        //  AUGUST 2026  (Last Month — ready to close)
        // ════════════════════════════════════════════════════════════

        // ── POS Orders (August) ──────────────────────────────────
        $this->posOrder($admin, $galaxy, 2, 37000, 37000, 'cash', '2026-08-02');
        $this->posOrder($admin, $charger, 10, 15000, 15000, 'cash', '2026-08-05');
        $this->posOrder($admin, $iphone, 1, 85000, 50000, 'partial', '2026-08-10');
        $this->posOrder($admin, $earbuds, 5, 12500, 0, 'due', '2026-08-15');
        $this->posOrder($admin, $rice, 20, 13000, 13000, 'cash', '2026-08-20');
        $this->posOrder($admin, $oil, 30, 6600, 6600, 'cash', '2026-08-25');

        // ── Online Orders (August) ──────────────────────────────
        $this->onlineOrder($galaxy, 1, 18500, 18500, 'paid', '2026-08-08');
        $this->onlineOrder($charger, 5, 7500, 0, 'due', '2026-08-18');

        // ── Purchases (August) ──────────────────────────────────
        $augPurchase = app(PurchaseService::class)->createFromItems(
            $supplier->id,
            [
                ['product' => $galaxy, 'product_stock' => null, 'quantity' => 20, 'unit_cost' => 11500.0],
                ['product' => $charger, 'product_stock' => null, 'quantity' => 100, 'unit_cost' => 750.0],
            ],
            60000,
            Carbon::parse('2026-08-03'),
            'August stock purchase'
        );

        $augPurchase2 = app(PurchaseService::class)->createFromItems(
            $supplier->id,
            [
                ['product' => $iphone, 'product_stock' => null, 'quantity' => 10, 'unit_cost' => 70000.0],
            ],
            300000,
            Carbon::parse('2026-08-12'),
            'iPhone restock'
        );

        // ── Expenses (August) ───────────────────────────────────
        $this->expense($business, 'Shop Rent', 8000, '2026-08-01');
        $this->expense($business, 'Electricity', 2500, '2026-08-05');
        $this->expense($business, 'Transport', 1200, '2026-08-10');
        $this->expense($business, 'Staff Salary', 15000, '2026-08-28');

        // ── Due collection (August) ─────────────────────────────
        $augDueOrder = Order::where('order_type', Order::TYPE_POS)
            ->where('payment_status', Order::PAYMENT_DUE)
            ->where('created_at', '>=', '2026-08-01')
            ->where('created_at', '<', '2026-09-01')
            ->first();
        if ($augDueOrder) {
            $remaining = (float) $augDueOrder->due_amount;
            if ($remaining > 0) {
                app(OrderService::class)->collectDuePayment($augDueOrder, $remaining, null, $admin->id);
            }
        }

        // ── Supplier payment (August) ──────────────────────────
        app(PurchaseService::class)->paySupplier($augPurchase, 50000, Carbon::parse('2026-08-20'));

        // ════════════════════════════════════════════════════════════
        //  SEPTEMBER 2026  (Running Month — today's data)
        // ════════════════════════════════════════════════════════════

        // ── POS Orders (September) ─────────────────────────────
        $this->posOrder($admin, $iphone, 2, 170000, 170000, 'cash', '2026-09-01');
        $this->posOrder($admin, $earbuds, 10, 25000, 25000, 'cash', '2026-09-02');
        $this->posOrder($admin, $galaxy, 3, 55500, 30000, 'partial', '2026-09-03');
        $this->posOrder($admin, $charger, 15, 22500, 22500, 'cash', '2026-09-04');

        // ── Online Orders (September) ─────────────────────────
        $this->onlineOrder($iphone, 1, 85000, 85000, 'paid', '2026-09-01');
        $this->onlineOrder($rice, 30, 19500, 0, 'due', '2026-09-03');
        $this->onlineOrder($earbuds, 3, 7500, 7500, 'paid', '2026-09-04');

        // ── Purchases (September) ─────────────────────────────
        app(PurchaseService::class)->createFromItems(
            $supplier->id,
            [
                ['product' => $galaxy, 'product_stock' => null, 'quantity' => 15, 'unit_cost' => 11500.0],
                ['product' => $rice, 'product_stock' => null, 'quantity' => 100, 'unit_cost' => 470.0],
                ['product' => $oil, 'product_stock' => null, 'quantity' => 80, 'unit_cost' => 155.0],
            ],
            80000,
            Carbon::parse('2026-09-02'),
            'September first restock'
        );

        // ── Expenses (September) ──────────────────────────────
        $this->expense($business, 'Shop Rent', 8000, '2026-09-01');
        $this->expense($business, 'Electricity', 2200, '2026-09-02');
        $this->expense($business, 'Internet', 1500, '2026-09-03');

        // ── Owner added money (September) ─────────────────────
        $money->record(MoneyTransaction::TYPE_OWNER_ADDED_MONEY, 20000, Carbon::parse('2026-09-01'), null, 'Owner capital injection');

        // ── Owner withdrawal (September) ──────────────────────
        $money->record(MoneyTransaction::TYPE_OWNER_WITHDRAWAL, 5000, Carbon::parse('2026-09-03'), null, 'Owner personal use');

        $this->command?->info('Demo data seeded successfully.');
        $this->command?->info('August 2026: 8 orders, 2 purchases, 4 expenses, 1 due collection, 1 supplier payment');
        $this->command?->info('September 2026: 7 orders, 1 purchase, 3 expenses, 1 owner added, 1 withdrawal');
    }

    private function product(Category $category, string $name, float $price, float $buying, int $stock): Product
    {
        return Product::firstOrCreate(
            ['slug' => Str::slug($name)],
            [
                'category_id' => $category->id,
                'name' => $name,
                'price' => $price,
                'sale_price' => $price,
                'buying_price' => $buying,
                'variant_product' => false,
                'unit_type' => 'count',
                'unit' => 'pcs',
                'track_stock' => true,
                'stock_qty' => $stock,
                'opening_stock_qty' => $stock,
                'is_active' => true,
            ]
        );
    }

    private function posOrder(User $admin, Product $product, int $qty, float $total, float $paid, string $status, string $date): Order
    {
        $paymentStatus = match ($status) {
            'cash' => Order::PAYMENT_CASH,
            'due' => Order::PAYMENT_DUE,
            'partial' => Order::PAYMENT_PARTIAL,
            default => Order::PAYMENT_CASH,
        };

        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'customer_name' => 'Walk-in Customer',
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => $paymentStatus,
            'subtotal' => $total,
            'total' => $total,
            'paid_amount' => $paid,
            'due_amount' => max(0, $total - $paid),
            'created_at' => Carbon::parse($date),
            'updated_at' => Carbon::parse($date),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => $product->price,
            'quantity' => $qty,
            'line_total' => $total,
            'buying_price' => $product->buying_price,
        ]);

        $product->increment('num_of_sale', $qty);

        if ($paid > 0) {
            app(MoneyService::class)->record(
                MoneyTransaction::TYPE_SALE_PAYMENT,
                $paid,
                Carbon::parse($date),
                $order,
                "POS sale {$order->order_number}"
            );
        }

        return $order;
    }

    private function onlineOrder(Product $product, int $qty, float $total, float $paid, string $paymentStatus, string $date): Order
    {
        $status = match ($paymentStatus) {
            'paid' => Order::PAYMENT_PAID,
            'due' => Order::PAYMENT_UNPAID,
            default => Order::PAYMENT_UNPAID,
        };

        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'customer_name' => 'Online Customer',
            'customer_phone' => '017'.rand(10000000, 99999999),
            'order_type' => Order::TYPE_ONLINE,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => $status,
            'subtotal' => $total,
            'total' => $total,
            'paid_amount' => $paid,
            'due_amount' => max(0, $total - $paid),
            'created_at' => Carbon::parse($date),
            'updated_at' => Carbon::parse($date),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => $product->price,
            'quantity' => $qty,
            'line_total' => $total,
            'buying_price' => $product->buying_price,
        ]);

        $product->increment('num_of_sale', $qty);

        if ($paid > 0) {
            app(MoneyService::class)->record(
                MoneyTransaction::TYPE_SALE_PAYMENT,
                $paid,
                Carbon::parse($date),
                $order,
                "Online sale {$order->order_number}"
            );
        }

        return $order;
    }

    private function expense(Business $business, string $category, float $amount, string $date): Expense
    {
        return Expense::create([
            'business_id' => $business->id,
            'category' => $category,
            'amount' => $amount,
            'expense_date' => Carbon::parse($date),
            'description' => "{$category} — {$date}",
        ]);
    }
}
