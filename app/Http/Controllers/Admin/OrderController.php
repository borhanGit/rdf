<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DuePaymentRequest;
use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Services\MoneyService;
use App\Services\MonthlyClosingService;
use App\Services\OrderNotificationService;
use App\Services\OrderService;
use App\Services\StarCustomerService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PDF;

class OrderController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:view_orders'])->only(['index', 'show', 'downloadInvoice', 'receipt']);
        $this->middleware(['permission:edit_orders'])->only(['updateStatus', 'updatePayment', 'updateTrackingCode', 'collectDuePayment']);
        $this->middleware(['permission:delete_orders'])->only(['destroy', 'bulkDelete']);
    }

    public function index(Request $request)
    {
        $query = Order::with(['items', 'user'])->withCount('items')->latest();

        // Delivery Status filter
        $deliveryStatus = $request->input('delivery_status');
        if ($deliveryStatus && $deliveryStatus !== 'all') {
            $query->where('status', $deliveryStatus);
        }

        // Payment Status filter
        $paymentStatus = $request->input('payment_status');
        if ($paymentStatus && $paymentStatus !== 'all') {
            if ($paymentStatus === 'due') {
                // "Due" means orders with payment_status = 'due' OR 'partial'
                // (orders that have outstanding balance, matching the Due/Partial card)
                $query->whereIn('payment_status', [Order::PAYMENT_DUE, Order::PAYMENT_PARTIAL]);
            } else {
                $query->where('payment_status', $paymentStatus);
            }
        }

        // Source filter
        $source = $request->input('source');
        if ($source && $source !== 'all') {
            if ($source === 'pos') {
                $query->where('order_type', Order::TYPE_POS);
            } elseif ($source === 'online') {
                $query->where('order_type', Order::TYPE_ONLINE);
            }
        }

        // Date Range filter (presets + custom)
        $datePreset = $request->input('date_preset');
        if ($datePreset && $datePreset !== 'all' && $datePreset !== 'custom') {
            $now = Carbon::today();
            match ($datePreset) {
                'today' => $query->whereDate('created_at', Carbon::today()),
                'yesterday' => $query->whereDate('created_at', Carbon::yesterday()),
                'last_7_days' => $query->whereBetween('created_at', [Carbon::today()->subDays(6)->startOfDay(), Carbon::today()->endOfDay()]),
                'this_month' => $query->whereBetween('created_at', [Carbon::today()->startOfMonth(), Carbon::today()->endOfMonth()]),
                default => null,
            };
        } else {
            // Custom date range (date_preset=custom) or no preset: apply the
            // from/to inputs when present.
            if ($request->filled('date_from')) {
                $query->whereDate('created_at', '>=', $request->input('date_from'));
            }
            if ($request->filled('date_to')) {
                $query->whereDate('created_at', '<=', $request->input('date_to'));
            }
        }

        // Search by order code
        if ($request->filled('search')) {
            $term = $request->input('search');
            $query->where(function ($q) use ($term) {
                $q->where('order_number', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhere('customer_phone', 'like', "%{$term}%")
                    ->orWhere('customer_email', 'like', "%{$term}%");
            });
        }

        $orders = $query->paginate(15)->withQueryString();

        // Inline search (admin list pages): return only the results partial.
        if ($request->ajax()) {
            return view('admin.orders._results', compact('orders'));
        }

        $orderStats = [
            'today_orders' => Order::whereDate('created_at', Carbon::today())->count(),
            'pending_orders' => Order::where('order_type', Order::TYPE_ONLINE)
                ->where('status', Order::STATUS_PENDING)->count(),
            'today_paid_orders' => Order::whereDate('created_at', Carbon::today())
                ->whereIn('payment_status', [Order::PAYMENT_PAID, Order::PAYMENT_CASH])->count(),
            'due_orders' => Order::whereIn('payment_status', [Order::PAYMENT_DUE, Order::PAYMENT_PARTIAL])->count(),
        ];

        return view('admin.orders.index', compact('orders', 'orderStats'));
    }

    public function show(Order $order)
    {
        $order->load(['items.product', 'user']);

        if (is_null($order->viewed_at)) {
            $order->update(['viewed_at' => now()]);
        }

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', Order::$statuses)],
        ]);

        if ($this->orderIsInClosedPeriod($order)) {
            return back()->withErrors(['message' => 'This month is closed. Reopen it to make changes.']);
        }

        $wasCancelled = $order->status === Order::STATUS_CANCELLED;
        $newStatus = $validated['status'];

        if ($newStatus === Order::STATUS_CANCELLED && ! $wasCancelled) {
            foreach ($order->items as $item) {
                if ($item->product) {
                    app(OrderService::class)->incrementStock(
                        $item->product,
                        $item->quantity,
                        $item->variation
                    );
                }
            }

            if ((float) $order->paid_amount > 0 && $order->isPos()) {
                try {
                    app(MoneyService::class)->recordRefund($order, (float) $order->paid_amount, now());
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        if ($wasCancelled && $newStatus !== Order::STATUS_CANCELLED) {
            foreach ($order->items as $item) {
                if ($item->product) {
                    app(OrderService::class)->decrementStock(
                        $item->product,
                        $item->quantity,
                        $item->variation
                    );
                }
            }
        }

        $order->update(['status' => $newStatus]);

        $notifyStatuses = [Order::STATUS_CONFIRMED, Order::STATUS_PICKED_UP, Order::STATUS_ON_THE_WAY, Order::STATUS_DELIVERED];
        if (in_array($newStatus, $notifyStatuses, true)) {
            app(OrderNotificationService::class)->statusUpdated($order);
        }

        return back()->with('success', 'Order status updated.');
    }

    public function updatePayment(Request $request, Order $order)
    {
        // The money moves today, so the closed-month guard is on today's date
        // — profit books into today's period (same rule as ReportController::payDue).
        if (app(MonthlyClosingService::class)->isPeriodLocked(today())) {
            return back()->withErrors(['message' => 'This month is closed. Reopen it to make changes.']);
        }

        $validated = $request->validate([
            'payment_status' => ['required', 'in:paid,unpaid'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
        ]);

        $newStatus = $validated['payment_status'];
        $wasStar = $order->user_id ? app(StarCustomerService::class)->isStar($order->user_id, 0) : false;

        // Marking an order paid (or cash / COD collected) must also record the
        // money actually received, otherwise the balance and the cash ledger
        // drift from the status (§10.5). Partial / unpaid keep recorded payments
        // and just recompute the live due.
        DB::transaction(function () use ($order, $newStatus, $validated) {
            if (in_array($newStatus, [Order::PAYMENT_PAID, Order::PAYMENT_CASH])) {
                $delta = max(0, (float) $order->total - (float) $order->paid_amount);

                $order->update([
                    'payment_status' => $newStatus,
                    'transaction_id' => $validated['transaction_id'] ?? $order->transaction_id,
                    'paid_amount' => $order->total,
                    'due_amount' => 0,
                    'paid_at' => now(),
                ]);

                // Only POS orders put money in the physical cashbox. Online
                // (prepaid/COD) collections settle outside the till and must not
                // touch Available Cash (business rule: cashbox = POS only).
                if ($delta > 0 && $order->isPos()) {
                    app(MoneyService::class)->record(
                        MoneyTransaction::TYPE_CUSTOMER_PAYMENT,
                        $delta,
                        now(),
                        $order,
                        "Payment recorded for order {$order->order_number}"
                    );
                }
            } else {
                $order->update([
                    'payment_status' => $newStatus,
                    'transaction_id' => $validated['transaction_id'] ?? $order->transaction_id,
                    'due_amount' => max(0, (float) $order->total - (float) $order->paid_amount),
                    'paid_at' => null,
                ]);
            }
        });

        if ($newStatus === Order::PAYMENT_PAID) {
            app(OrderNotificationService::class)->paid($order);
        }

        if ($order->user_id) {
            app(OrderNotificationService::class)->checkStarCrossing($order->user, $order, $wasStar);
        }

        return back()->with('success', 'Payment status updated.');
    }

    public function updateTrackingCode(Request $request, Order $order)
    {
        $validated = $request->validate([
            'tracking_code' => ['nullable', 'string', 'max:100'],
        ]);

        $order->update(['tracking_code' => $validated['tracking_code']]);

        return back()->with('success', 'Tracking code updated.');
    }

    public function destroy(Order $order)
    {
        if (! in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_CANCELLED])) {
            return back()->withErrors(['message' => 'Only pending or cancelled orders can be deleted.']);
        }

        if ($this->orderIsInClosedPeriod($order)) {
            return back()->withErrors(['message' => 'This month is closed. Reopen it to make changes.']);
        }

        foreach ($order->items as $item) {
            if ($item->product && $order->status !== Order::STATUS_CANCELLED) {
                app(OrderService::class)->incrementStock(
                    $item->product,
                    $item->quantity,
                    $item->variation
                );
                $item->product->decrement('num_of_sale', $item->quantity);
            }
        }

        $order->delete();

        return back()->with('success', 'Order deleted.');
    }

    public function bulkDelete(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        $closings = app(MonthlyClosingService::class);
        $orders = Order::whereIn('id', $validated['ids'])->get();

        $deleted = 0;
        $skippedClosed = 0;

        foreach ($orders as $order) {
            if (! in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_CANCELLED])) {
                continue;
            }

            // §10.9: orders inside a closed month are read-only — skip them
            // instead of silently deleting history.
            if ($this->orderIsInClosedPeriod($order)) {
                $skippedClosed++;

                continue;
            }

            foreach ($order->items as $item) {
                if ($item->product && $order->status !== Order::STATUS_CANCELLED) {
                    app(OrderService::class)->incrementStock(
                        $item->product,
                        $item->quantity,
                        $item->variation
                    );
                    $item->product->decrement('num_of_sale', $item->quantity);
                }
            }

            $order->delete();
            $deleted++;
        }

        $message = "{$deleted} order(s) deleted.";
        if ($skippedClosed > 0) {
            $message .= " {$skippedClosed} skipped — their month is closed. Reopen it to make changes.";
        }

        return response()->json(['success' => true, 'message' => $message]);
    }

    public function downloadInvoice(Order $order)
    {
        $order->load('items.product');

        $pdf = PDF::loadView('admin.orders.invoice', compact('order'), [], [
            'instanceConfigurator' => function ($mpdf) {
                // Existing Latin fallback
                $mpdf->useSubstitutions = true;
                $mpdf->backupSubsFont = ['dejavusanscondensed'];

                // Bengali complex-script shaping (matras/conjuncts) is enabled per-font
                // via `useOTL` in config/pdf.php `font_data` (lohit_bengali). mPDF has no
                // global `useOTL` property, so it must be set there, not here.
                $mpdf->autoScriptToLang = true;    // detect script per character run
                $mpdf->autoLangToFont = true;      // auto-pick correct font per detected script
            },
        ]);

        return response($pdf->output())
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="invoice-'.$order->order_number.'.pdf"');
    }

    public function collectDuePayment(DuePaymentRequest $request, Order $order)
    {
        if (! $order->isPos()) {
            return back()->withErrors(['message' => 'Due collection is only available for POS orders.']);
        }

        if (! $order->hasDue()) {
            return back()->withErrors(['message' => 'This order has no outstanding due balance.']);
        }

        // The money moves today (cash in hand now), so the guard is on today's
        // date — profit books into today's period, not the order's date.
        if (app(MonthlyClosingService::class)->isPeriodLocked(today())) {
            return back()->withErrors(['message' => 'This month is closed. Reopen it to make changes.']);
        }

        $validated = $request->validated();
        $order = app(OrderService::class)->collectDuePayment(
            $order,
            (float) $validated['amount'],
            $validated['note'] ?? null,
            auth()->id()
        );

        $remaining = (float) $order->due_amount;
        $message = $remaining <= 0
            ? "Payment collected. Order {$order->order_number} is fully settled."
            : "Payment collected. {$remaining} remaining due.";

        return back()->with('success', $message);
    }

    public function receipt(Order $order)
    {
        $order->load('items');

        return view('admin.orders.receipt', compact('order'));
    }

    protected function orderIsInClosedPeriod(Order $order): bool
    {
        return app(MonthlyClosingService::class)->isPeriodLocked($order->created_at);
    }
}
