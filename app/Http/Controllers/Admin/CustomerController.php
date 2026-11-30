<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerStoreRequest;
use App\Http\Requests\CustomerUpdateRequest;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CustomerController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:view_customers'])->only(['index', 'create', 'store', 'show']);
        $this->middleware(['permission:edit_customers'])->only(['edit', 'update']);
    }

    public function index(Request $request)
    {
        $query = User::where('is_admin', false)->latest();

        if ($request->filled('q')) {
            $term = $request->input('q');
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        // One aggregate instead of dueBalance() per row (N+1): same scope as
        // User::dueBalance() — due/partial orders plus the previous_due column.
        $customers = $query->withCount('orders')
            ->withSum(['orders as due_sum' => fn ($q) => $q
                ->whereIn('payment_status', [Order::PAYMENT_DUE, Order::PAYMENT_PARTIAL])
                ->where('due_amount', '>', 0)], 'due_amount')
            ->paginate(15)
            ->withQueryString();

        // Inline search (admin list pages): return only the results partial.
        if ($request->ajax()) {
            return view('admin.customers._results', compact('customers'));
        }

        $totalCustomers = User::where('is_admin', false)->count();
        $newCustomersThisMonth = User::where('is_admin', false)
            ->whereBetween('created_at', [now()->startOfMonth(), now()])
            ->count();

        return view('admin.customers.index', compact('customers', 'totalCustomers', 'newCustomersThisMonth'));
    }

    public function create()
    {
        return view('admin.customers.create');
    }

    public function store(CustomerStoreRequest $request)
    {
        $validated = $request->validated();

        $customer = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'],
            'address' => $validated['address'] ?? null,
            'password' => Hash::make('password'),
            'is_guest' => false,
            // Nullable input living in a NOT NULL column.
            'previous_due' => (float) ($validated['previous_due'] ?? 0),
        ]);

        return redirect()->route('admin.customers.show', $customer->id)
            ->with('success', "Customer \"{$customer->name}\" created successfully.");
    }

    public function show(User $customer)
    {
        abort_if($customer->is_admin, 403);

        $customer->load(['orders.items']);

        return view('admin.customers.show', compact('customer'));
    }

    public function edit(User $customer)
    {
        abort_if($customer->is_admin, 403);

        return view('admin.customers.edit', compact('customer'));
    }

    public function update(CustomerUpdateRequest $request, User $customer)
    {
        abort_if($customer->is_admin, 403);

        $validated = $request->validated();

        // Checkbox semantics: unchecked submits nothing, so normalize a real 0/1;
        // previous_due is nullable input that lives in a NOT NULL column.
        $validated['sms_reminders_enabled'] = $request->boolean('sms_reminders_enabled');
        $validated['previous_due'] = (float) ($validated['previous_due'] ?? 0);

        $customer->update($validated);

        return redirect()->route('admin.customers.show', $customer->id)
            ->with('success', "Customer \"{$customer->name}\" updated successfully.");
    }
}
