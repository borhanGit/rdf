<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Models\SmsReminder;
use App\Models\User;
use App\Services\MoneyService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Bulk load-test dataset for performance testing.
 *
 * OPT-IN ONLY — deliberately NOT part of DatabaseSeeder, so tests and
 * fresh installs are unaffected.
 *
 *   php artisan db:seed --class=LoadTestDataSeeder
 *
 * Assumption: reference/config tables (divisions, districts, permissions,
 * settings, businesses) are left as-is; every transactional table gets
 * the requested volume or at least 50 rows.
 */
class LoadTestDataSeeder extends Seeder
{
    private const CATEGORIES = 30;

    private const PRODUCTS = 200;

    private const CUSTOMERS = 10000;

    private const SUPPLIERS = 200;

    private const STAFF = 50;

    private const ORDERS_DEFAULT = 250;

    private const PURCHASES = 60;

    private const EXPENSES = 60;

    private const WISHLISTS = 100;

    private const NOTIFICATIONS = 100;

    private const CLOSINGS = 50;

    private string $passwordHash;

    private int $businessId;

    /** @var array<int, array{id:int, name:string, email:string, phone:string}> */
    private array $customers = [];

    /** @var array<int, array{id:int, name:string, sku:string, price:float, buying_price:float}> */
    private array $products = [];

    /** @var array<int, int> order_items rows generated per order, in insertion order */
    private array $itemCounts = [];

    /** @var array<int, int> payment row generated per order (0 or 1), in insertion order */
    private array $paymentCounts = [];

    /** @var array<int, string|null> payment date per order (aligned with orderRows, null when unpaid) */
    private array $paidDates = [];

    private int $ordersCount = 0;

    /** @var array<int, int> purchase_items rows generated per purchase, in insertion order */
    private array $purchaseItemCounts = [];

    public function run(): void
    {
        if (User::where('email', 'like', '%@load.test')->exists()) {
            $this->command?->error('Load-test data already present (@load.test users found) — skipping to avoid duplicates.');

            return;
        }

        $admin = User::where('email', 'admin@example.com')->first();
        $business = Business::forCurrent();
        if (! $admin || ! $business) {
            $this->command?->error('Run DatabaseSeeder first (admin user / business missing).');

            return;
        }

        $started = microtime(true);
        $this->businessId = $business->id;
        $this->passwordHash = Hash::make('password');

        $this->seedCategories();
        $this->seedCustomers();
        $this->seedStaff();
        $this->seedSuppliers();
        $this->seedAttributes();
        $this->seedProducts();
        $this->seedOrders($admin->id);
        $this->seedPurchases();
        $this->seedExpenses();
        $this->seedExtras();

        $seconds = round(microtime(true) - $started, 1);
        $this->command?->info("Load-test data seeded in {$seconds}s.");
        $this->command?->info(sprintf(
            'categories=%d products=%d product_stocks=%d users=%d suppliers=%d staff=%d attributes=%d attribute_values=%d orders=%d order_items=%d order_payments=%d purchases=%d purchase_items=%d expenses=%d expense_categories=%d money_transactions=%d wishlists=%d notifications=%d monthly_closings=%d sms_reminders=%d gateway_transactions=%d media=%d',
            DB::table('categories')->count(),
            DB::table('products')->count(),
            DB::table('product_stocks')->count(),
            DB::table('users')->count(),
            DB::table('suppliers')->count(),
            DB::table('staff')->count(),
            DB::table('attributes')->count(),
            DB::table('attribute_values')->count(),
            DB::table('orders')->count(),
            DB::table('order_items')->count(),
            DB::table('order_payments')->count(),
            DB::table('purchases')->count(),
            DB::table('purchase_items')->count(),
            DB::table('expenses')->count(),
            DB::table('expense_categories')->count(),
            DB::table('money_transactions')->count(),
            DB::table('wishlists')->count(),
            DB::table('notifications')->count(),
            DB::table('monthly_closings')->count(),
            DB::table('sms_reminders')->count(),
            DB::table('gateway_transactions')->count(),
            DB::table('media')->count(),
        ));
    }

    private function seedCategories(): void
    {
        $names = [
            'Grocery', 'Mobile Phones', 'Electronics', 'Fashion', 'Home & Kitchen',
            'Beauty & Health', 'Sports & Outdoors', 'Books & Stationery', 'Toys & Games',
            'Automotive', 'Pet Supplies', 'Baby Care', 'Beverages', 'Snacks',
            'Frozen Food', 'Bakery', 'Dairy', 'Meat & Fish', 'Fruits & Vegetables',
            'Cleaning Supplies', 'Home Appliances', 'Computer & Office', 'Camera & Audio',
            'Wearables', 'Bags & Luggage', 'Footwear', 'Jewellery', 'Watches',
            'Gardening', 'Industrial Tools',
        ];

        $rows = [];
        foreach ($names as $i => $name) {
            $seq = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
            $rows[] = [
                'name' => $name,
                'code' => 'LC'.$seq,
                'slug' => 'load-category-'.$seq,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        DB::table('categories')->insert($rows);
    }

    private function seedCustomers(): void
    {
        $prefixes = ['013', '014', '015', '016', '017', '018', '019'];
        $batch = [];
        for ($i = 1; $i <= self::CUSTOMERS; $i++) {
            $batch[] = [
                'name' => fake()->name(),
                'email' => "customer{$i}@load.test",
                'password' => $this->passwordHash,
                'phone' => $prefixes[$i % 7].str_pad((string) $i, 7, '0', STR_PAD_LEFT),
                'address' => fake()->address(),
                'is_admin' => false,
                'is_guest' => false,
                'sms_reminders_enabled' => true,
                'created_at' => now()->subDays(mt_rand(0, 730)),
                'updated_at' => now(),
            ];
            if (count($batch) >= 500) {
                DB::table('users')->insert($batch);
                $batch = [];
            }
        }
        if ($batch !== []) {
            DB::table('users')->insert($batch);
        }

        $this->customers = DB::table('users')
            ->where('email', 'like', 'customer%@load.test')
            ->orderBy('id')
            ->get(['id', 'name', 'email', 'phone'])
            ->map(fn ($u) => ['id' => (int) $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone])
            ->all();
    }

    private function seedStaff(): void
    {
        $roleIds = [];
        foreach (['Manager', 'Cashier'] as $name) {
            $existing = DB::table('roles')->where('name', $name)->where('guard_name', 'web')->value('id');
            $roleIds[] = $existing ?? DB::table('roles')->insertGetId([
                'name' => $name,
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $batch = [];
        for ($i = 1; $i <= self::STAFF; $i++) {
            $batch[] = [
                'name' => fake()->name(),
                'email' => "staff{$i}@load.test",
                'password' => $this->passwordHash,
                'phone' => '0198'.str_pad((string) (100000 + $i), 7, '0', STR_PAD_LEFT),
                'address' => fake()->address(),
                'is_admin' => false,
                'is_guest' => false,
                'sms_reminders_enabled' => false,
                'created_at' => now()->subDays(mt_rand(0, 365)),
                'updated_at' => now(),
            ];
        }
        DB::table('users')->insert($batch);

        $staffRows = [];
        $userIds = DB::table('users')->where('email', 'like', 'staff%@load.test')->orderBy('id')->pluck('id');
        foreach ($userIds as $userId) {
            $staffRows[] = [
                'user_id' => $userId,
                'role_id' => $roleIds[array_rand($roleIds)],
                'salary_amount' => rand(8, 30) * 500,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        DB::table('staff')->insert($staffRows);
    }

    private function seedSuppliers(): void
    {
        $rows = [];
        for ($i = 1; $i <= self::SUPPLIERS; $i++) {
            $rows[] = [
                'business_id' => $this->businessId,
                'name' => 'Supplier '.str_pad((string) $i, 3, '0', STR_PAD_LEFT).' '.fake()->company(),
                'phone' => '0168'.str_pad((string) (100000 + $i), 7, '0', STR_PAD_LEFT),
                'address' => fake()->address(),
                'created_at' => now()->subDays(mt_rand(0, 730)),
                'updated_at' => now(),
            ];
        }
        DB::table('suppliers')->insert($rows);
    }

    private function seedAttributes(): void
    {
        $colors = ['Red', 'Blue', 'Green', 'Black', 'White', 'Grey', 'Navy', 'Olive'];
        $attrRows = [];
        for ($i = 1; $i <= 50; $i++) {
            $attrRows[] = [
                'name' => 'Load Attribute '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        DB::table('attributes')->insert($attrRows);

        $valueRows = [];
        foreach (DB::table('attributes')->where('name', 'like', 'Load Attribute%')->orderBy('id')->pluck('id') as $id) {
            $valueRows[] = [
                'attribute_id' => $id,
                'value' => $colors[array_rand($colors)],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        DB::table('attribute_values')->insert($valueRows);
    }

    private function seedProducts(): void
    {
        $categoryIds = DB::table('categories')->where('slug', 'like', 'load-category-%')->pluck('id')->all();
        $nouns = ['Wireless Speaker', 'Cotton T-Shirt', 'Rice Bag', 'LED Bulb', 'Power Bank', 'Desk Chair', 'Coffee Mug', 'Running Shoes', 'Notebook', 'Hand Blender'];

        $rows = [];
        for ($i = 1; $i <= self::PRODUCTS; $i++) {
            $price = mt_rand(100, 50000);
            $rows[] = [
                'category_id' => $categoryIds[array_rand($categoryIds)],
                'name' => 'Load Product '.str_pad((string) $i, 4, '0', STR_PAD_LEFT).' '.$nouns[$i % 10],
                'slug' => 'load-product-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'sku' => 'SKU-LT-'.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                'barcode' => $i % 2 === 0 ? (string) (8901000000000 + $i) : null,
                'short_description' => 'Load-test product #'.$i,
                'description' => 'Generated by LoadTestDataSeeder for performance testing.',
                'price' => $price,
                'sale_price' => $i % 5 === 0 ? (int) round($price * 0.9) : null,
                'buying_price' => (int) round($price * mt_rand(55, 85) / 100),
                'unit_type' => 'count',
                'unit' => 'pcs',
                'stock_qty' => mt_rand(0, 500),
                'opening_stock_qty' => mt_rand(50, 500),
                'low_stock_threshold' => 5,
                'needs_restock' => false,
                'track_stock' => true,
                'variant_product' => $i % 7 === 0,
                'todays_deal' => $i % 17 === 0,
                'num_of_sale' => 0,
                'is_active' => true,
                'online' => $i % 4 !== 0,
                'created_at' => now()->subDays(mt_rand(0, 300)),
                'updated_at' => now(),
            ];
        }
        DB::table('products')->insert($rows);

        $this->products = DB::table('products')
            ->where('slug', 'like', 'load-product-%')
            ->orderBy('id')
            ->get(['id', 'name', 'sku', 'price', 'buying_price'])
            ->map(fn ($p) => [
                'id' => (int) $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'price' => (float) $p->price,
                'buying_price' => (float) $p->buying_price,
            ])
            ->all();

        // Variant products (every 7th): 2 stock rows each → 58 rows
        $stockRows = [];
        foreach ($this->products as $index => $p) {
            if (($index + 1) % 7 !== 0) {
                continue;
            }
            foreach (['Variant A', 'Variant B'] as $variant) {
                $stockRows[] = [
                    'product_id' => $p['id'],
                    'variant' => $variant,
                    'sku' => $p['sku'].'-'.substr($variant, -1),
                    'barcode' => null,
                    'price' => $p['price'],
                    'sale_price' => null,
                    'buying_price' => $p['buying_price'],
                    'qty' => mt_rand(5, 100),
                    'opening_stock_qty' => mt_rand(10, 100),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }
        DB::table('product_stocks')->insert($stockRows);
    }

    private function seedOrders(int $adminId): void
    {
        $this->ordersCount = (int) env('LOADTEST_ORDERS', self::ORDERS_DEFAULT);

        $districtIds = DB::table('districts')->pluck('id')->all();
        $divisionIds = DB::table('divisions')->pluck('id')->all();
        $areas = ['Dhaka', 'Chattogram', 'Sylhet', 'Khulna', 'Rajshahi', 'Barishal', 'Rangpur', 'Mymensingh'];
        $paymentMethods = ['cod', 'bkash', 'nagad', 'rocket'];
        $statuses = [
            Order::STATUS_DELIVERED => 55,
            Order::STATUS_PENDING => 10,
            Order::STATUS_CONFIRMED => 10,
            Order::STATUS_PICKED_UP => 8,
            Order::STATUS_ON_THE_WAY => 7,
            Order::STATUS_CANCELLED => 10,
        ];

        $orderRows = $itemRows = $paymentRows = [];
        $sales = [];

        for ($i = 1; $i <= $this->ordersCount; $i++) {
            $isPos = mt_rand(1, 100) <= 40;
            $picked = [];
            for ($k = 0, $itemsCount = mt_rand(1, 4); $k < $itemsCount; $k++) {
                $p = $this->products[array_rand($this->products)];
                $qty = mt_rand(1, 5);
                $picked[$p['id']] = ['product' => $p, 'qty' => $qty];
            }

            $subtotal = 0;
            foreach ($picked as ['product' => $p, 'qty' => $qty]) {
                $subtotal += (int) ($p['price'] * $qty);
            }

            $discount = mt_rand(1, 100) <= 30 ? (int) round($subtotal * mt_rand(5, 15) / 100) : 0;
            $cod = mt_rand(1, 100) <= 40 ? rand(1, 3) * 20 : 0;
            $total = max(1, $subtotal - $discount + $cod);

            $status = $this->weighted($statuses);

            // POS (walk-in) orders must be fully paid - no due/partial allowed
            if ($isPos) {
                $paymentRoll = mt_rand(1, 100);
                $paymentStatus = $paymentRoll <= 50 ? Order::PAYMENT_CASH : Order::PAYMENT_PAID;
            } else {
                $paymentRoll = mt_rand(1, 100);
                $paymentStatus = $paymentRoll <= 35 ? Order::PAYMENT_CASH
                    : ($paymentRoll <= 55 ? Order::PAYMENT_PAID
                        : ($paymentRoll <= 75 ? Order::PAYMENT_PARTIAL
                            : Order::PAYMENT_DUE));
            }
            if ($status === Order::STATUS_CANCELLED) {
                $paymentStatus = Order::PAYMENT_UNPAID;
            }

            $paid = match ($paymentStatus) {
                Order::PAYMENT_CASH, Order::PAYMENT_PAID => $total,
                Order::PAYMENT_PARTIAL => (int) round($total * mt_rand(30, 70) / 100),
                default => 0,
            };
            $due = $total - $paid;

            $createdAt = now()->subDays(mt_rand(0, 365))->subMinutes(mt_rand(0, 1439));
            $paymentAt = $createdAt->copy()->addDays(mt_rand(0, 5));
            if ($paymentAt->isFuture()) {
                $paymentAt = now();
            }
            $fullyPaid = $paid >= $total && $paid > 0;

            $customer = $isPos && mt_rand(1, 100) <= 30 ? null : $this->customers[array_rand($this->customers)];

            $orderRows[] = [
                'order_number' => 'ORD-LT-'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'user_id' => $customer['id'] ?? null,
                'customer_name' => $customer['name'] ?? 'Walk-in Customer',
                'customer_email' => $customer['email'] ?? null,
                'customer_phone' => $customer['phone'] ?? null,
                'shipping_address' => $isPos ? null : fake()->address(),
                'delivery_area' => $areas[array_rand($areas)],
                'is_delivery_free' => mt_rand(0, 1),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'cod_charge' => $cod,
                'total' => $total,
                'payment_method' => $isPos ? 'cash' : $paymentMethods[array_rand($paymentMethods)],
                'payment_status' => $paymentStatus,
                'status' => $status,
                'source' => $isPos ? 'admin' : 'web',
                'order_type' => $isPos ? Order::TYPE_POS : Order::TYPE_ONLINE,
                'paid_amount' => $paid,
                'due_amount' => $due,
                'transaction_id' => ! $isPos && $fullyPaid ? 'TXN-LT-'.str_pad((string) $i, 6, '0', STR_PAD_LEFT) : null,
                'paid_at' => $fullyPaid ? $paymentAt->toDateTimeString() : null,
                'tracking_code' => $status === Order::STATUS_DELIVERED && mt_rand(0, 1) ? 'TRK-LT-'.str_pad((string) $i, 6, '0', STR_PAD_LEFT) : null,
                'district_id' => $isPos ? null : $districtIds[array_rand($districtIds)],
                'division_id' => $isPos ? null : $divisionIds[array_rand($divisionIds)],
                'created_at' => $createdAt->toDateTimeString(),
                'updated_at' => $createdAt->toDateTimeString(),
            ];

            $this->itemCounts[] = count($picked);
            foreach ($picked as ['product' => $p, 'qty' => $qty]) {
                $itemRows[] = [
                    'order_id' => 0, // patched below
                    'product_id' => $p['id'],
                    'product_name' => $p['name'],
                    'product_sku' => $p['sku'],
                    'unit_price' => $p['price'],
                    'quantity' => $qty,
                    'line_total' => (int) ($p['price'] * $qty),
                    'buying_price' => $p['buying_price'],
                    'created_at' => $createdAt->toDateTimeString(),
                    'updated_at' => $createdAt->toDateTimeString(),
                ];
                if ($status !== Order::STATUS_CANCELLED) {
                    $sales[$p['id']] = ($sales[$p['id']] ?? 0) + $qty;
                }
            }

            $this->paymentCounts[] = $paid > 0 ? 1 : 0;
            $this->paidDates[$i - 1] = $paid > 0 ? $paymentAt->toDateTimeString() : null;
            if ($paid > 0) {
                $paymentRows[] = [
                    'order_id' => 0, // patched below
                    'amount' => $paid,
                    'paid_at' => $paymentAt->toDateTimeString(),
                    'note' => 'Load-test payment',
                    'created_by' => $adminId,
                    'created_at' => $paymentAt->toDateTimeString(),
                    'updated_at' => $paymentAt->toDateTimeString(),
                ];
            }
        }

        // Insert orders in batches to avoid "too many placeholders" error
        $batchSize = 500;
        $allOrderIds = [];
        $allOrderRows = $orderRows;
        $allItemRows = $itemRows;
        $allPaymentRows = $paymentRows;

        for ($batchStart = 0; $batchStart < count($allOrderRows); $batchStart += $batchSize) {
            $batchEnd = min($batchStart + $batchSize, count($allOrderRows));
            $batchOrderRows = array_slice($allOrderRows, $batchStart, $batchEnd - $batchStart);

            DB::table('orders')->insert($batchOrderRows);

            $batchOrderIds = DB::table('orders')
                ->where('order_number', 'like', 'ORD-LT-%')
                ->where('id', '>', ($allOrderIds[count($allOrderIds) - 1] ?? 0))
                ->orderBy('id')
                ->pluck('id')
                ->all();

            $allOrderIds = array_merge($allOrderIds, $batchOrderIds);

            // Insert order_items for this batch
            $itemCursor = 0;
            for ($i = 0; $i < $batchStart; $i++) {
                $itemCursor += $this->itemCounts[$i];
            }
            $batchItemCount = 0;
            for ($i = $batchStart; $i < $batchEnd; $i++) {
                $batchItemCount += $this->itemCounts[$i];
            }
            $batchItemRows = array_slice($allItemRows, $itemCursor, $batchItemCount);
            $itemIndex = 0;
            foreach ($batchOrderIds as $localIndex => $orderId) {
                $globalIndex = $batchStart + $localIndex;
                for ($k = 0, $count = $this->itemCounts[$globalIndex]; $k < $count; $k++) {
                    $batchItemRows[$itemIndex]['order_id'] = $orderId;
                    $itemIndex++;
                }
            }
            DB::table('order_items')->insert($batchItemRows);

            // Insert order_payments for this batch
            $paymentCursor = 0;
            for ($i = 0; $i < $batchStart; $i++) {
                $paymentCursor += $this->paymentCounts[$i];
            }
            $batchPaymentCount = 0;
            for ($i = $batchStart; $i < $batchEnd; $i++) {
                $batchPaymentCount += $this->paymentCounts[$i];
            }
            $batchPaymentRows = array_slice($allPaymentRows, $paymentCursor, $batchPaymentCount);
            $paymentIndex = 0;
            for ($i = $batchStart; $i < $batchEnd; $i++) {
                if ($this->paymentCounts[$i] === 1) {
                    $batchPaymentRows[$paymentIndex]['order_id'] = $batchOrderIds[$i - $batchStart];
                    $paymentIndex++;
                }
            }
            DB::table('order_payments')->insert($batchPaymentRows);
        }

        // §10 ledger: every amount received is booked as a sale_payment
        $money = app(MoneyService::class);
        foreach ($allOrderRows as $index => $row) {
            if ($row['paid_amount'] <= 0) {
                continue;
            }
            $money->record(
                MoneyTransaction::TYPE_SALE_PAYMENT,
                (float) $row['paid_amount'],
                Carbon::parse($this->paidDates[$index]),
                null,
                'Load-test sale '.$row['order_number']
            );
        }

        foreach ($sales as $productId => $qty) {
            DB::table('products')->where('id', $productId)->increment('num_of_sale', $qty);
        }
    }

    private function seedPurchases(): void
    {
        $supplierIds = DB::table('suppliers')->pluck('id')->all();

        $purchaseRows = $itemRows = [];
        $paidAmounts = [];
        $paidDates = [];

        for ($i = 1; $i <= self::PURCHASES; $i++) {
            $total = 0;
            $chosen = [];
            for ($k = 0, $itemsCount = mt_rand(1, 3); $k < $itemsCount; $k++) {
                $p = $this->products[array_rand($this->products)];
                $chosen[] = [$p, mt_rand(5, 50)];
            }

            $this->purchaseItemCounts[] = count($chosen);
            foreach ($chosen as [$p, $qty]) {
                $unitCost = max(1, (int) round($p['buying_price'] * mt_rand(90, 110) / 100));
                $total += $unitCost * $qty;
                $itemRows[] = [
                    'purchase_id' => 0, // patched below
                    'product_id' => $p['id'],
                    'product_name' => $p['name'],
                    'quantity' => $qty,
                    'unit' => 'pcs',
                    'unit_cost' => $unitCost,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $roll = mt_rand(1, 100);
            $paid = $roll <= 40 ? $total : ($roll <= 65 ? (int) round($total * mt_rand(30, 70) / 100) : 0);
            $purchaseDate = now()->subDays(mt_rand(0, 365));

            $purchaseRows[] = [
                'business_id' => $this->businessId,
                'supplier_id' => $supplierIds[array_rand($supplierIds)],
                'type' => 'normal',
                'purchase_number' => 'PUR-LT-'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'total_amount' => $total,
                'paid_amount' => $paid,
                'due_amount' => $total - $paid,
                'payment_status' => $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
                'purchase_date' => $purchaseDate->toDateString(),
                'note' => 'Load-test purchase #'.$i,
                'created_at' => $purchaseDate,
                'updated_at' => $purchaseDate,
            ];
            $paidAmounts[] = $paid;
            $paidDates[] = $purchaseDate->toDateString();
        }

        DB::table('purchases')->insert($purchaseRows);
        $purchaseIds = DB::table('purchases')->where('purchase_number', 'like', 'PUR-LT-%')->orderBy('id')->pluck('id')->all();

        $cursor = 0;
        foreach ($purchaseIds as $index => $purchaseId) {
            for ($k = 0, $count = $this->purchaseItemCounts[$index]; $k < $count; $k++) {
                $itemRows[$cursor + $k]['purchase_id'] = $purchaseId;
            }
            $cursor += $count;
        }
        DB::table('purchase_items')->insert($itemRows);

        $money = app(MoneyService::class);
        foreach ($purchaseRows as $index => $row) {
            if ($paidAmounts[$index] <= 0) {
                continue;
            }
            $money->record(
                MoneyTransaction::TYPE_PURCHASE_PAYMENT,
                (float) $paidAmounts[$index],
                Carbon::parse($paidDates[$index]),
                null,
                'Load-test purchase '.$row['purchase_number']
            );
        }
    }

    private function seedExpenses(): void
    {
        $existingCount = DB::table('expense_categories')->count();
        $rows = [];
        for ($i = $existingCount + 1; $i <= 50; $i++) {
            $rows[] = [
                'business_id' => $this->businessId,
                'name' => 'Load Expense Cat '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        if ($rows !== []) {
            DB::table('expense_categories')->insert($rows);
        }
        $categoryNames = DB::table('expense_categories')->pluck('name')->all();

        $money = app(MoneyService::class);
        $expenseRows = [];
        for ($i = 1; $i <= self::EXPENSES; $i++) {
            $category = $categoryNames[array_rand($categoryNames)];
            $date = now()->subDays(mt_rand(0, 365));
            $expenseRows[] = [
                'business_id' => $this->businessId,
                'category' => $category,
                'amount' => mt_rand(2, 250) * 100,
                'expense_date' => $date->toDateString(),
                'description' => "Load-test {$category} #{$i}",
                'created_at' => $date,
                'updated_at' => $date,
            ];
        }
        DB::table('expenses')->insert($expenseRows);

        foreach ($expenseRows as $row) {
            $money->record(
                MoneyTransaction::TYPE_BUSINESS_EXPENSE,
                (float) $row['amount'],
                Carbon::parse($row['expense_date']),
                null,
                $row['description']
            );
        }
    }

    private function seedExtras(): void
    {
        $money = app(MoneyService::class);
        $windowStart = now()->subDays(365);

        $money->record(MoneyTransaction::TYPE_OPENING_CASH, 50000, $windowStart->copy(), null, 'Load-test opening cash');
        $money->record(MoneyTransaction::TYPE_OWNER_ADDED_MONEY, 100000, $windowStart->copy()->addMonth(), null, 'Load-test owner capital');
        for ($i = 1; $i <= 10; $i++) {
            $money->record(
                MoneyTransaction::TYPE_OWNER_WITHDRAWAL,
                rand(5, 50) * 1000,
                $windowStart->copy()->addDays(mt_rand(1, 360)),
                null,
                "Load-test withdrawal #{$i}"
            );
        }

        // Wishlists — unique user/product pairs
        $seen = [];
        $rows = [];
        while (count($rows) < self::WISHLISTS) {
            $u = $this->customers[array_rand($this->customers)]['id'];
            $p = $this->products[array_rand($this->products)]['id'];
            if (isset($seen[$u.'-'.$p])) {
                continue;
            }
            $seen[$u.'-'.$p] = true;
            $rows[] = ['user_id' => $u, 'product_id' => $p, 'created_at' => now(), 'updated_at' => now()];
        }
        DB::table('wishlists')->insert($rows);

        // Notifications
        $rows = [];
        for ($i = 1; $i <= self::NOTIFICATIONS; $i++) {
            $customer = $this->customers[array_rand($this->customers)];
            $rows[] = [
                'id' => (string) Str::uuid(),
                'type' => 'App\Notifications\OrderStatusNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $customer['id'],
                'data' => json_encode([
                    'message' => "Load-test notification #{$i}",
                    'order_number' => 'ORD-LT-'.str_pad((string) mt_rand(1, $this->ordersCount), 6, '0', STR_PAD_LEFT),
                ]),
                'read_at' => mt_rand(0, 1) ? now()->subDays(mt_rand(0, 30)) : null,
                'created_at' => now()->subDays(mt_rand(0, 90)),
                'updated_at' => now(),
            ];
        }
        DB::table('notifications')->insert($rows);

        // Monthly closings — draft only (never 'closed', so nothing becomes read-only)
        $rows = [];
        for ($i = self::CLOSINGS; $i >= 1; $i--) {
            $month = now()->subMonthsNoOverflow($i);
            $sales = rand(50, 900) * 1000;
            $cost = (int) round($sales * rand(55, 75) / 100);
            $expenses = rand(5, 60) * 1000;
            $gross = $sales - $cost;
            $rows[] = [
                'business_id' => $this->businessId,
                'period_start' => $month->copy()->startOfMonth()->toDateString(),
                'period_end' => $month->copy()->endOfMonth()->toDateString(),
                'opening_stock_value' => rand(10, 500) * 1000,
                'purchases_value' => rand(50, 700) * 1000,
                'closing_stock_value' => rand(10, 500) * 1000,
                'cost_of_products_sold' => $cost,
                'total_sales' => $sales,
                'gross_profit' => $gross,
                'total_expenses' => $expenses,
                'estimated_profit' => $gross - $expenses,
                'customer_due' => rand(0, 200) * 1000,
                'supplier_payable' => rand(0, 200) * 1000,
                'closing_cash' => rand(0, 300) * 1000,
                'status' => 'draft',
                'created_at' => $month->copy()->endOfMonth(),
                'updated_at' => $month->copy()->endOfMonth(),
            ];
        }
        DB::table('monthly_closings')->insert($rows);

        // SMS reminders — 50 rows, mixed sent/failed
        $rows = [];
        for ($i = 1; $i <= 50; $i++) {
            $customer = $this->customers[$i % count($this->customers)];
            $failed = mt_rand(1, 100) <= 30;
            $at = now()->subDays(mt_rand(0, 60));
            $rows[] = [
                'customer_id' => $customer['id'],
                'phone' => $customer['phone'],
                'total_due' => rand(5, 500) * 100,
                'message' => "Dear {$customer['name']}, please pay your due. Thanks.",
                'segments' => 1,
                'status' => $failed ? SmsReminder::STATUS_FAILED : SmsReminder::STATUS_SENT,
                'driver' => 'log',
                'error' => $failed ? 'insufficient balance (load test)' : null,
                'sent_at' => $failed ? null : $at,
                'created_at' => $at,
                'updated_at' => $at,
            ];
        }
        DB::table('sms_reminders')->insert($rows);

        // Gateway transactions — 50 rows
        $orders = DB::table('orders')->where('order_number', 'like', 'ORD-LT-%')->get(['id', 'total'])->all();
        $methods = ['sslcommerz', 'bkash', 'nagad'];
        $rows = [];
        for ($i = 1; $i <= 50; $i++) {
            $order = $orders[array_rand($orders)];
            $failed = mt_rand(1, 100) <= 20;
            $at = now()->subDays(mt_rand(0, 365));
            $rows[] = [
                'order_id' => $order->id,
                'method' => $methods[array_rand($methods)],
                'tran_id' => 'GT-LT-'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'val_id' => $failed ? null : 'VAL-LT-'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'amount' => $order->total,
                'status' => $failed ? 'FAILED' : 'VALID',
                'validated_at' => $failed ? null : $at,
                'created_at' => $at,
                'updated_at' => $at,
            ];
        }
        DB::table('gateway_transactions')->insert($rows);

        // Media — 50 rows attached to products (placeholder files)
        $rows = [];
        for ($i = 1; $i <= 50; $i++) {
            $p = $this->products[array_rand($this->products)];
            $rows[] = [
                'model_type' => 'App\Models\Product',
                'model_id' => $p['id'],
                'collection_name' => 'images',
                'name' => 'load-media-'.$i,
                'file_name' => "load-product-{$i}.jpg",
                'mime_type' => 'image/jpeg',
                'disk' => 'public',
                'size' => rand(20, 400) * 1024,
                'manipulations' => '[]',
                'custom_properties' => '[]',
                'generated_conversions' => '[]',
                'responsive_images' => '[]',
                'order_column' => $i,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        DB::table('media')->insert($rows);
    }

    /**
     * @param  array<string, int>  $weights
     */
    private function weighted(array $weights): string
    {
        $total = array_sum($weights);
        $roll = mt_rand(1, $total);
        foreach ($weights as $value => $weight) {
            if ($roll <= $weight) {
                return $value;
            }
            $roll -= $weight;
        }

        return (string) array_key_first($weights);
    }
}
