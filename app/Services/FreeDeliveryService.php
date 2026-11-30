<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\Carbon;

class FreeDeliveryService
{
    /**
     * Check if delivery should be free based on configured rules.
     *
     * @param  float  $subtotal  The order subtotal (before delivery charge)
     * @return bool True if delivery should be free
     */
    public function isDeliveryFree(float $subtotal): bool
    {
        if ($this->isRule1Active($subtotal)) {
            return true;
        }

        if ($this->isRule2Active()) {
            return true;
        }

        return false;
    }

    /**
     * Check if Rule 1 (minimum order amount) is active and satisfied.
     */
    private function isRule1Active(float $subtotal): bool
    {
        if (! Setting::get('free_delivery_rule1_enabled', false)) {
            return false;
        }

        $minAmount = (float) Setting::get('free_delivery_min_amount', 0);

        return $subtotal >= $minAmount;
    }

    /**
     * Check if Rule 2 (date range) is active and currently within range.
     */
    private function isRule2Active(): bool
    {
        if (! Setting::get('free_delivery_rule2_enabled', false)) {
            return false;
        }

        $startDate = Setting::get('free_delivery_start_date');
        $endDate = Setting::get('free_delivery_end_date');

        if (! $startDate || ! $endDate) {
            return false;
        }

        $today = Carbon::today();
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        return $today->between($start, $end);
    }

    /**
     * Get the free delivery message for the storefront banner.
     */
    public function getBannerMessage(): ?string
    {
        // Rule 1 takes priority for banner message
        if (Setting::get('free_delivery_rule1_enabled', false)) {
            $minAmount = (float) Setting::get('free_delivery_min_amount', 0);
            $currency = Setting::get('currency', 'BDT');
            $symbol = $this->getCurrencySymbol($currency);

            return "Free shipping on orders over {$symbol}{$minAmount}";
        }

        // Rule 2 message
        if (Setting::get('free_delivery_rule2_enabled', false)) {
            $startDate = Setting::get('free_delivery_start_date');
            $endDate = Setting::get('free_delivery_end_date');

            if ($startDate && $endDate) {
                $start = Carbon::parse($startDate)->format('M d');
                $end = Carbon::parse($endDate)->format('M d');

                return "Free shipping from {$start} to {$end}";
            }
        }

        return null;
    }

    /**
     * Check if any free delivery rule is active (for conditional display).
     */
    public function isAnyRuleActive(): bool
    {
        return Setting::get('free_delivery_rule1_enabled', false) || Setting::get('free_delivery_rule2_enabled', false);
    }

    /**
     * Get the currency symbol for display.
     */
    private function getCurrencySymbol(string $currency): string
    {
        $symbols = [
            'BDT' => '৳',
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'INR' => '₹',
        ];

        return $symbols[$currency] ?? '$';
    }
}
