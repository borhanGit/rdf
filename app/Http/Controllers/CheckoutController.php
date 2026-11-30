<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Division;
use App\Models\Setting;
use App\Models\User;
use App\Services\CartService;
use App\Services\FreeDeliveryService;
use App\Services\OrderService;
use App\Services\StarCustomerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cart,
        protected OrderService $orders,
        protected FreeDeliveryService $freeDelivery
    ) {}

    public function index()
    {
        $items = $this->cart->items();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index');
        }

        $paymentMethods = Setting::get('payment_methods', 'cod,stripe');
        $methodList = collect(explode(',', $paymentMethods))->map(fn ($m) => trim($m))->filter();
        $defaultMethod = $methodList->contains('cod') ? 'cod' : $methodList->first();

        $user = auth()->user();
        $subtotal = $this->cart->subtotal();

        // Check if delivery should be free
        $isDeliveryFree = $this->freeDelivery->isDeliveryFree($subtotal);
        $freeDeliveryMessage = $this->freeDelivery->getBannerMessage();

        $user = auth()->user();

        return view('checkout', [
            'items' => $items,
            'subtotal' => $subtotal,
            'starDiscount' => $this->starDiscountFor($user?->id, $subtotal),
            'paymentMethods' => $paymentMethods,
            'defaultMethod' => $defaultMethod,
            'divisions' => Division::orderBy('sort_order')->get(['id', 'name']),
            'districts' => District::orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'division_id']),
            'defaultDivisionId' => old('division_id', $user?->division_id),
            'defaultDistrictId' => old('district_id', $user?->district_id),
            'dhakaDistrictIds' => District::where('name', 'Dhaka')->pluck('id')->all(),
            'codChargeInside' => (float) Setting::get('cod_charge_inside', 0),
            'codChargeOutside' => (float) Setting::get('cod_charge_outside', 0),
            'isDeliveryFree' => $isDeliveryFree,
            'freeDeliveryMessage' => $freeDeliveryMessage,
        ]);
    }

    /**
     * Star-customer discount for the given cart subtotal, or 0 when the customer
     * is not a star (feature disabled, threshold not met, or guest checkout).
     * The prospective cart subtotal is counted so the order that crosses the
     * monthly threshold also earns the reward.
     */
    protected function starDiscountFor(?int $userId, float $subtotal): float
    {
        if (! $userId) {
            return 0.0;
        }

        $service = app(StarCustomerService::class);

        // The order being placed does NOT count toward star status — a customer
        // only earns the reward after an order is fully paid, so the first order
        // (even one that crosses the threshold) gets no discount.
        return $service->isStar($userId, 0)
            ? $service->discountAmount($subtotal)
            : 0.0;
    }

    public function placeOrder(Request $request)
    {
        $items = $this->cart->items();

        if ($items->isEmpty()) {
            return back()->withErrors(['message' => 'Your cart is empty.']);
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'division_id' => ['required', 'integer', 'exists:divisions,id'],
            'district_id' => ['required', 'integer', 'exists:districts,id'],
            'shipping_address' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:2000'],
            'payment_method' => ['required', 'string', 'in:cod,stripe,manual,sslcommerz'],
        ]);

        // The district must actually belong to the selected division.
        if (! District::where('id', $validated['district_id'])->where('division_id', $validated['division_id'])->exists()) {
            return back()->withErrors(['district_id' => 'The selected district does not belong to the selected division.'])->withInput();
        }

        // Logged-in customers must use their own (free) phone number so the
        // profile stays in sync (users.phone is UNIQUE).
        if (Auth::check() && User::where('phone', $validated['customer_phone'])->whereKeyNot(Auth::id())->exists()) {
            return back()->withErrors(['customer_phone' => 'Phone number already in use.'])->withInput();
        }

        foreach ($items as $item) {
            $variation = $item->cart_variation ?? null;

            if ($variation) {
                if ($item->cart_quantity > $variation->qty) {
                    return back()->withErrors(['message' => "Only {$variation->qty} of {$item->name} ({$variation->variant}) in stock."]);
                }

                continue;
            }

            if ($item->isOutOfStock()) {
                return back()->withErrors(['message' => "Sorry, {$item->name} is out of stock."]);
            }

            if ($item->cart_quantity > $item->stock_qty) {
                return back()->withErrors(['message' => "Only {$item->stock_qty} of {$item->name} in stock."]);
            }
        }

        // Delivery area is derived from the district: only the "Dhaka"
        // district itself counts as inside; every other district (Gazipur,
        // Faridpur, etc.) is outside. The district-based COD charge applies
        // when the customer pays cash on delivery.
        $isInsideDhaka = District::query()
            ->whereKey($validated['district_id'])
            ->where('name', 'Dhaka')
            ->exists();

        // Check if delivery should be free based on free delivery rules
        $subtotal = $this->cart->subtotal();
        $isDeliveryFree = $this->freeDelivery->isDeliveryFree($subtotal);

        // Always store the courier cost in cod_charge (used for profit calculation)
        $codCharge = $isInsideDhaka
            ? (float) Setting::get('cod_charge_inside', 0)
            : (float) Setting::get('cod_charge_outside', 0);

        $order = $this->orders->createFromCart([
            'user_id' => Auth::id(),
            'name' => $validated['customer_name'],
            'email' => $validated['customer_email'],
            'phone' => $validated['customer_phone'],
            'address' => $validated['shipping_address'],
            'district_id' => $validated['district_id'],
            'division_id' => $validated['division_id'],
            'note' => $validated['note'] ?? null,
        ], $items, [
            'payment_method' => $validated['payment_method'],
            'delivery_area' => $isInsideDhaka ? 'inside' : 'outside',
            'is_delivery_free' => $isDeliveryFree,
            'cod_charge' => $codCharge,
            'discount' => $this->starDiscountFor(Auth::id(), $this->cart->subtotal()),
        ]);

        if (Auth::check()) {
            Auth::user()->update([
                'phone' => $validated['customer_phone'],
                'address' => $validated['shipping_address'],
                'division_id' => $validated['division_id'],
                'district_id' => $validated['district_id'],
            ]);
        }

        $this->cart->clear();

        if (in_array($validated['payment_method'], ['stripe', 'sslcommerz'], true)) {
            return redirect()->route('checkout.payment', ['order' => $order->id]);
        }

        return redirect()->route('orders.thankyou', ['order' => $order->id]);
    }
}
