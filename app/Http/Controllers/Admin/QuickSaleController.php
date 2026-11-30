<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\User;
use App\Rules\WholeNumber;
use App\Services\OrderService;
use App\Services\StarCustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

class QuickSaleController extends Controller
{
    public function __construct(protected OrderService $orders)
    {
        $this->middleware(['permission:view_pos'])->only(['index']);
        $this->middleware(['permission:make_sale'])->only(['addItem', 'removeItem', 'updateQuantity', 'clearCart', 'searchCustomer', 'quickAddCustomer', 'starCustomer', 'store']);
    }

    public function index()
    {
        // Get sales count per product (total quantity sold) for popularity sorting
        $salesCounts = OrderItem::query()
            ->selectRaw('product_id, SUM(quantity) as total_sold')
            ->groupBy('product_id')
            ->pluck('total_sold', 'product_id');

        $products = Product::active()
            ->with(['category', 'variations'])
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'price' => $p->price,
                'sale_price' => $p->sale_price,
                'effective_price' => $p->effective_price,
                'unit_type' => $p->unit_type,
                'unit' => $p->unit,
                'stock_qty' => (float) $p->stock_qty,
                'track_stock' => $p->track_stock,
                'variant_product' => $p->variant_product,
                'is_active' => $p->is_active,
                'image' => $p->image,
                'sales_count' => (float) ($salesCounts[$p->id] ?? 0),
                'category' => $p->category ? ['id' => $p->category->id, 'name' => $p->category->name] : null,
                'variations' => $p->variations->map(fn (ProductStock $v) => [
                    'variant' => $v->variant,
                    'effective_price' => $v->effective_price,
                    'qty' => (float) $v->qty,
                    'sku' => $v->sku,
                ])->toArray(),
            ])
            ->sortByDesc('sales_count')
            ->values();

        $categories = $products->pluck('category')->filter()->unique('id')->values();

        return view('admin.quick-sell.index', [
            'products' => $products,
            'categories' => $categories,
            'posCart' => $this->buildCartItems(),
            'posSubtotal' => $this->subtotal(),
        ]);
    }

    public function addItem(Request $request, Product $product): JsonResponse
    {
        // Validation-only hardening (owner-approved): shape-check the raw
        // inputs. No business behavior changes — stock checks and cart math
        // below are untouched.
        $validated = $request->validate([
            'quantity' => ['nullable', 'numeric', 'min:0.001', 'max:999999'],
            'variant' => ['nullable', 'string', 'max:255'],
        ]);

        $product->load('variations');
        $quantity = max(0.001, (float) ($validated['quantity'] ?? 1));
        $variant = $validated['variant'] ?? null;
        $variation = null;

        if ($product->variant_product) {
            $variation = $product->variations->firstWhere('variant', $variant);

            if (! $variation) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please select a valid variation.',
                ], 422);
            }
        } elseif ($product->isOutOfStock()) {
            return response()->json([
                'success' => false,
                'message' => "{$product->name} is out of stock.",
            ], 422);
        }

        $available = $product->variant_product ? $variation->qty : $product->stock_qty;

        if ($product->track_stock && $quantity > $available) {
            $unit = $product->unit ?? 'pcs';

            return response()->json([
                'success' => false,
                'message' => "Only {$available} {$unit} of {$product->name} in stock.",
            ], 422);
        }

        $key = $this->key($product->id, $variant);
        $cart = session('pos_cart', []);

        if (isset($cart[$key])) {
            $newQty = $cart[$key] + $quantity;
            if ($product->track_stock && $newQty > $available) {
                $unit = $product->unit ?? 'pcs';

                return response()->json([
                    'success' => false,
                    'message' => "Cannot add more. Only {$available} {$unit} available.",
                ], 422);
            }
            $cart[$key] = $newQty;
        } else {
            $cart[$key] = $quantity;
        }

        session(['pos_cart' => $cart]);

        return response()->json([
            'success' => true,
            'message' => "{$product->name}".($variant ? " ({$variant})" : '').' added.',
            'cart' => $this->buildCartItems(),
            'subtotal' => $this->subtotal(),
        ]);
    }

    public function removeItem(string $key): JsonResponse
    {
        $cart = session('pos_cart', []);
        unset($cart[$key]);
        session(['pos_cart' => $cart]);

        return response()->json([
            'success' => true,
            'cart' => $this->buildCartItems(),
            'subtotal' => $this->subtotal(),
        ]);
    }

    public function updateQuantity(Request $request, string $key): JsonResponse
    {
        // Validation-only hardening (owner-approved): shape-check the raw
        // quantity. No business behavior changes.
        $validated = $request->validate([
            'quantity' => ['nullable', 'numeric', 'min:0.001', 'max:999999'],
        ]);

        $cart = session('pos_cart', []);

        if (! isset($cart[$key])) {
            return response()->json(['success' => false, 'message' => 'Item not found in cart.'], 404);
        }

        $quantity = max(0.001, (float) ($validated['quantity'] ?? 1));

        // Parse product ID and variant from key
        [$productId, $variant] = array_pad(explode(':', $key, 2), 2, null);
        $product = Product::with('variations')->find((int) $productId);

        if (! $product) {
            return response()->json(['success' => false, 'message' => 'Product not found.'], 404);
        }

        $variation = $variant ? $product->variations->firstWhere('variant', $variant) : null;
        $available = $product->variant_product ? ($variation?->qty ?? 0) : $product->stock_qty;

        if ($product->track_stock && $quantity > $available) {
            $unit = $product->unit ?? 'pcs';

            return response()->json([
                'success' => false,
                'message' => "Only {$available} {$unit} available.",
            ], 422);
        }

        $cart[$key] = $quantity;
        session(['pos_cart' => $cart]);

        return response()->json([
            'success' => true,
            'cart' => $this->buildCartItems(),
            'subtotal' => $this->subtotal(),
        ]);
    }

    public function clearCart(): JsonResponse
    {
        session()->forget('pos_cart');

        return response()->json([
            'success' => true,
            'cart' => collect(),
            'subtotal' => 0,
        ]);
    }

    public function searchCustomer(Request $request): JsonResponse
    {
        $q = $request->input('q', '');

        if (strlen($q) < 2) {
            return response()->json(['customers' => []]);
        }

        $customers = User::where('is_admin', false)
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            })
            ->limit(10)
            ->get(['id', 'name', 'phone', 'email', 'address']);

        $starService = app(StarCustomerService::class);
        $customers = $customers->map(function (User $customer) use ($starService) {
            return [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'email' => $customer->email,
                'address' => $customer->address,
                'is_star' => $starService->isStar($customer->id, 0),
            ];
        });

        return response()->json(['customers' => $customers]);
    }

    public function quickAddCustomer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => ['required', 'string', 'max:30', 'unique:users,phone', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'address' => 'nullable|string|max:500',
        ], [
            'name.required' => 'Customer name is required.',
            'name.max' => 'Customer name is too long.',
            'phone.required' => 'Phone number is required.',
            'phone.unique' => 'This phone number is already registered.',
            'phone.regex' => 'Please enter a valid phone number (7-30 digits).',
            'address.max' => 'Address is too long.',
        ]);

        $customer = User::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => null,
            'address' => $validated['address'] ?? null,
            'password' => Hash::make('password'),
            'is_guest' => true,
        ]);

        return response()->json([
            'success' => true,
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'address' => $customer->address,
                'is_star' => false,
            ],
        ]);
    }

    /**
     * Returns whether the given customer currently qualifies as a star customer
     * (including the prospective spend of the in-progress sale) plus the
     * configured discount so the POS can auto-fill the discount field.
     */
    public function starCustomer(Request $request, User $user): JsonResponse
    {
        $subtotal = (float) $request->query('subtotal', 0);
        $service = app(StarCustomerService::class);

        return response()->json([
            'is_star' => $service->isStar($user->id, 0),
            'discount_type' => $service->discountType(),
            'discount_value' => $service->discountValue(),
            'monthly_paid' => $service->monthlyPaidSpend($user->id),
            'threshold' => $service->threshold(),
        ]);
    }

    public function store(Request $request)
    {
        $posCart = session('pos_cart', []);

        if (empty($posCart)) {
            return back()->withErrors(['message' => 'Add at least one product to the sale.']);
        }

        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:users,id'],
            'discount' => ['nullable', 'numeric', 'min:0', new WholeNumber],
            'payment_type' => ['required', 'in:cash,due,partial'],
            'paid_amount' => ['nullable', 'numeric', 'min:0', new WholeNumber],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'customer_id.exists' => 'Selected customer does not exist.',
            'payment_type.required' => 'Please select a payment type.',
            'payment_type.in' => 'Invalid payment type.',
        ]);

        $items = $this->buildCartItems();

        if ($items->isEmpty()) {
            return back()->withErrors(['message' => 'Cart is empty.']);
        }

        $paymentType = $validated['payment_type'];

        // A customer is required for credit sales (due / partial) but not for
        // cash walk-in sales — cash orders record the customer as a guest.
        if (! $validated['customer_id'] && $paymentType !== 'cash') {
            return back()->withErrors(['message' => 'Please select a customer for this '.$paymentType.' sale.']);
        }

        // Resolve customer (may be null for a cash walk-in sale)
        $customer = $validated['customer_id'] ? User::findOrFail($validated['customer_id']) : null;

        // Partial payment validation
        $paymentType = $validated['payment_type'];
        if ($paymentType === 'partial') {
            $paidAmountInput = (float) ($validated['paid_amount'] ?? 0);
            if ($paidAmountInput <= 0) {
                return back()->withErrors(['message' => 'Enter the amount paid by the customer.']);
            }
        }

        // Calculate totals
        $subtotal = $this->subtotal();
        $discount = (float) ($validated['discount'] ?? 0);
        $total = max(0, $subtotal - $discount);

        // Partial payment: paid must be less than total
        if ($paymentType === 'partial' && $total > 0) {
            $paidAmountInput = (float) ($validated['paid_amount'] ?? 0);
            if ($paidAmountInput >= $total) {
                return back()->withErrors(['message' => 'Partial amount must be less than the total. Use Cash for full payment.']);
            }
        }

        // Determine paid_amount and payment_status
        match ($paymentType) {
            'cash' => [
                'paid_amount' => $total,
                'payment_status' => Order::PAYMENT_CASH,
            ],
            'due' => [
                'paid_amount' => 0,
                'payment_status' => Order::PAYMENT_DUE,
            ],
            'partial' => [
                'paid_amount' => min((float) ($validated['paid_amount'] ?? 0), $total),
                'payment_status' => Order::PAYMENT_PARTIAL,
            ],
        };

        $paidAmount = match ($paymentType) {
            'cash' => $total,
            'due' => 0,
            'partial' => min((float) ($validated['paid_amount'] ?? 0), $total),
        };

        $order = $this->orders->createFromCart([
            'user_id' => $customer?->id,
            'name' => $customer?->name ?? 'Walk-in Customer',
            'email' => $customer?->email,
            'phone' => $customer?->phone,
            'address' => $customer?->address,
            'note' => $validated['note'] ?? null,
        ], $items, [
            'order_type' => Order::TYPE_POS,
            'payment_method' => 'cash',
            'payment_status' => match ($paymentType) {
                'cash' => Order::PAYMENT_CASH,
                'due' => Order::PAYMENT_DUE,
                'partial' => Order::PAYMENT_PARTIAL,
            },
            'paid_amount' => $paidAmount,
            'discount' => $discount,
            'source' => 'admin',
        ]);

        session()->forget('pos_cart');

        return redirect()->route('admin.quick-sell.index')
            ->with('pos_success', "Sale {$order->order_number} completed successfully!")
            ->with('pos_order_id', $order->id);
    }

    // ─── Private Helpers ────────────────────────────────────────

    private function key(int $productId, ?string $variant = null): string
    {
        return $variant ? "{$productId}:{$variant}" : (string) $productId;
    }

    private function buildCartItems(): Collection
    {
        $posCart = session('pos_cart', []);

        if (empty($posCart)) {
            return collect();
        }

        $productIds = collect(array_keys($posCart))
            ->map(fn ($key) => (int) explode(':', $key)[0])
            ->unique()
            ->values();

        $products = Product::whereIn('id', $productIds)->with('variations')->get()->keyBy('id');

        return collect($posCart)->map(function ($quantity, $key) use ($products) {
            [$productId, $variant] = array_pad(explode(':', $key, 2), 2, null);

            $product = $products[(int) $productId] ?? null;
            if (! $product) {
                return null;
            }

            $variation = $variant
                ? $product->variations->firstWhere('variant', $variant)
                : null;

            return [
                'cart_key' => $key,
                'cart_quantity' => $quantity,
                'cart_variant' => $variant,
                // Pass the resolved ProductStock model so OrderService can record
                // variation_id on the order line (and decrement the right variant's
                // stock). Without it, profit reports fall back to the parent
                // product's buying price instead of the variant's. (Phase 2 §2.3)
                'cart_variation' => $variation,
                'id' => $product->id,
                'name' => $product->name,
                'unit_type' => $product->unit_type,
                'unit' => $product->unit ?? 'pcs',
                'effective_price' => $variation ? $variation->effective_price : $product->effective_price,
                'buying_price' => $variation ? $variation->buying_price : $product->buying_price,
                'image' => $product->image,
            ];
        })->filter()->values();
    }

    private function subtotal(): float
    {
        return round($this->buildCartItems()->sum(function ($p) {
            $price = $p['effective_price'] ?? 0;

            return $price * $p['cart_quantity'];
        }), 0);
    }
}
