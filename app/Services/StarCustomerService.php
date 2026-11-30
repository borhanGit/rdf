<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Carbon;

class StarCustomerService
{
    public function isEnabled(): bool
    {
        return (bool) Setting::get('star_customer_enabled', false);
    }

    public function threshold(): float
    {
        return (float) Setting::get('star_customer_threshold', 0);
    }

    public function discountType(): string
    {
        return (string) Setting::get('star_customer_discount_type', 'percentage');
    }

    public function discountValue(): float
    {
        return (float) Setting::get('star_customer_discount_value', 0);
    }

    /**
     * Money the customer has actually paid this calendar month on non-cancelled
     * orders. An order counts its full `total` once it is paid
     * (payment_status = 'paid' — this also covers COD orders that are marked
     * delivered but whose paid_amount is still 0 until a payment is recorded),
     * otherwise the recorded paid_amount. Because only paid spend qualifies,
     * a customer only becomes a star after an order is fully paid, and the star
     * reward then applies to every later order placed that month.
     */
    public function monthlyPaidSpend(int $userId, ?Carbon $now = null): float
    {
        $now = $now ?? now();

        return (float) Order::query()
            ->where('user_id', $userId)
            ->where('status', '<>', Order::STATUS_CANCELLED)
            ->whereYear('created_at', $now->year)
            ->whereMonth('created_at', $now->month)
            ->selectRaw("sum(case when payment_status = 'paid' then subtotal - discount else paid_amount end) as spent")
            ->value('spent') ?? 0;
    }

    /**
     * Whether the user qualifies as a star customer right now. The prospective
     * spend of the order being placed is included so the very order that pushes
     * them over the threshold also earns the discount.
     */
    public function isStar(int $userId, float $prospectiveSpend = 0, ?Carbon $now = null): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $threshold = $this->threshold();
        if ($threshold <= 0) {
            return false;
        }

        return ($this->monthlyPaidSpend($userId, $now) + $prospectiveSpend) >= $threshold;
    }

    /**
     * Discount amount for a given subtotal (goods value) based on the
     * configured type/value. Never exceeds the subtotal and is never negative.
     */
    public function discountAmount(float $subtotal): float
    {
        if (! $this->isEnabled()) {
            return 0.0;
        }

        $value = $this->discountValue();
        if ($value <= 0) {
            return 0.0;
        }

        $subtotal = round((float) $subtotal, 0);

        $amount = $this->discountType() === 'percentage'
            ? round($subtotal * ($value / 100), 0)
            : round(min($value, $subtotal), 0);

        return max(0.0, $amount);
    }

    /**
     * IDs of users who currently qualify as star customers this month. Used to
     * badge and filter customers in the admin list without N+1 per-row checks.
     *
     * @return array<int>
     */
    public function starUserIdsThisMonth(?Carbon $now = null): array
    {
        if (! $this->isEnabled() || $this->threshold() <= 0) {
            return [];
        }

        $now = $now ?? now();
        $threshold = $this->threshold();

        $spentSql = 'sum(case when payment_status = \'paid\' then subtotal - discount else paid_amount end)';

        return Order::query()
            ->where('status', '<>', Order::STATUS_CANCELLED)
            ->whereNotNull('user_id')
            ->whereYear('created_at', $now->year)
            ->whereMonth('created_at', $now->month)
            ->groupBy('user_id')
            ->selectRaw("user_id, {$spentSql} as paid")
            ->havingRaw("{$spentSql} >= ?", [$threshold])
            ->pluck('user_id')
            ->all();
    }
}
