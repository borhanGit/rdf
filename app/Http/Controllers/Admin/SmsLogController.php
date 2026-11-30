<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SmsReminder;
use App\Models\User;
use Illuminate\Http\Request;

class SmsLogController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:view_sms_logs']);
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'not-sent' ? 'not-sent' : 'log';
        $status = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));

        $logs = SmsReminder::with('customer')
            ->when(in_array($status, ['queued', 'sent', 'failed'], true), fn ($query) => $query->where('status', $status))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('phone', 'like', "%{$q}%")
                        ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%{$q}%"));
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $failed = null;
        $notAttempted = [];

        if ($tab === 'not-sent') {
            $failed = SmsReminder::with('customer')
                ->where('status', SmsReminder::STATUS_FAILED)
                ->latest('id')
                ->paginate(15, ['*'], 'failed_page')
                ->withQueryString();

            $notAttempted = $this->notAttemptedCustomers();
        }

        return view('admin.sms-logs.index', compact('tab', 'status', 'q', 'logs', 'failed', 'notAttempted'));
    }

    /**
     * Due customers with reminders switched on, a phone number, and no
     * reminder row ever — i.e. the scheduler has never attempted them.
     *
     * @return array<int, array{customer: User, total_due: float}>
     */
    private function notAttemptedCustomers(): array
    {
        $dueByUser = Order::query()
            ->whereIn('payment_status', [Order::PAYMENT_DUE, Order::PAYMENT_PARTIAL])
            ->where('due_amount', '>', 0)
            ->groupBy('user_id')
            ->selectRaw('user_id, SUM(due_amount) as total_due')
            ->pluck('total_due', 'user_id');

        if ($dueByUser->isEmpty()) {
            return [];
        }

        return User::query()
            ->where('is_admin', false)
            ->where('sms_reminders_enabled', true)
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->whereDoesntHave('smsReminders')
            ->whereIn('id', $dueByUser->keys())
            ->orderBy('name')
            ->limit(100)
            ->get()
            ->map(fn (User $customer) => [
                'customer' => $customer,
                'total_due' => (float) $dueByUser[$customer->id],
            ])
            ->all();
    }
}
