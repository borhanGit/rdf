<?php

namespace App\Http\Controllers;

use App\Http\Requests\PasswordUpdateRequest;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\District;
use App\Models\Division;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\ProfileService;
use App\Services\StarCustomerService;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $ordersQuery = $user->orders();

        $stats = [
            'total_orders' => (clone $ordersQuery)->count(),
            'pending_orders' => (clone $ordersQuery)->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_CONFIRMED])->count(),
            'delivered_orders' => (clone $ordersQuery)->where('status', Order::STATUS_DELIVERED)->count(),
            'total_spent' => (clone $ordersQuery)->where('status', '!=', Order::STATUS_CANCELLED)->sum(DB::raw('subtotal - discount')),
            'wishlist_count' => $user->wishlist()->count(),
        ];

        $recentOrders = $user->orders()->with('items')->latest()->take(5)->get();

        return view('account.dashboard', compact('stats', 'recentOrders'));
    }

    public function orders()
    {
        $orders = auth()->user()->orders()->with('items')->latest()->paginate(10);

        return view('account.orders', compact('orders'));
    }

    public function profile()
    {
        $user = auth()->user()->load(['division', 'district']);
        $isStar = app(StarCustomerService::class)->isStar($user->id, 0);

        return view('account.profile', [
            'user' => $user,
            'isStar' => $isStar,
            'divisions' => Division::orderBy('sort_order')->get(['id', 'name']),
            'districts' => District::orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'division_id']),
        ]);
    }

    public function updateProfile(ProfileUpdateRequest $request, ProfileService $profileService)
    {
        $data = $request->validated();
        $avatar = $request->file('avatar');
        unset($data['avatar']);

        $profileService->updateProfile($request->user(), $data, $avatar);

        return redirect()
            ->route('account.profile')
            ->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(PasswordUpdateRequest $request, ProfileService $profileService)
    {
        $profileService->changePassword($request->user(), $request->validated('password'));

        return redirect()
            ->route('account.profile')
            ->with('success', 'Password changed successfully.');
    }

    public function show(Order $order)
    {
        $this->authorizeOrder($order);

        return view('account.order-show', compact('order'));
    }

    public function cancel(Order $order)
    {
        $this->authorizeOrder($order);

        if (! in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_CONFIRMED])) {
            return back()->withErrors(['message' => 'This order can no longer be cancelled.']);
        }

        $order->update(['status' => Order::STATUS_CANCELLED]);

        foreach ($order->items as $item) {
            if ($item->product) {
                app(OrderService::class)->incrementStock($item->product, $item->quantity);
            }
        }

        return back()->with('success', 'Order cancelled.');
    }

    protected function authorizeOrder(Order $order): void
    {
        abort_unless($order->user_id === auth()->id(), 403);
    }
}
