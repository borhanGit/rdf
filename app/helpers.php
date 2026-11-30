<?php

use App\Models\Product;
use App\Models\Setting;

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('currency_symbol')) {
    function currency_symbol(?string $currency = null): string
    {
        $currency = $currency ?: setting('currency', 'BDT');

        $symbols = [
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'BDT' => '৳',
            'INR' => '₹',
            'PKR' => '₨',
            'AED' => 'د.إ',
            'SAR' => '﷼',
            'MYR' => 'RM',
            'SGD' => '$',
            'AUD' => 'A$',
            'CAD' => 'C$',
        ];

        return $symbols[$currency] ?? '$';
    }
}

if (! function_exists('format_price')) {
    /**
     * Display money (presentation layer only — never feeds calculations).
     *
     * Rule: always round to whole number; thousands separators.
     *   100.00     → ৳100
     *   1500.00    → ৳1,500
     *   1500.50    → ৳1,501
     *   99.75      → ৳100
     *   1000000.00 → ৳1,000,000
     *   0.00       → ৳0
     */
    function format_price($amount): string
    {
        $amount = (float) $amount;
        $amount = round($amount);

        return currency_symbol().number_format($amount, 0);
    }
}

if (! function_exists('format_money')) {
    /**
     * Alias for format_price() so the naming matches the display concern.
     */
    function format_money($amount): string
    {
        return format_price($amount);
    }
}

if (! function_exists('format_price_whole')) {
    /**
     * Display money rounded to whole Taka (no paisa) — presentation layer only.
     *
     * Used on purchase & supplier pages where the business works in whole Taka;
     * stored values stay exact. Examples:
     *   2000.05    → ৳2,000
     *   1500.50    → ৳1,500
     *   99.75      → ৳100
     */
    function format_price_whole($amount): string
    {
        return format_price(round((float) $amount));
    }
}

if (! function_exists('format_money_whole')) {
    /**
     * Alias for format_price_whole() so the naming matches the display concern.
     */
    function format_money_whole($amount): string
    {
        return format_price_whole($amount);
    }
}

if (! function_exists('format_quantity')) {
    /**
     * Display a quantity (presentation layer only — never feeds calculations).
     *
     * Rule: hide unnecessary trailing zeros, keep meaningful decimals, up to 3.
     *   10.000 → 10
     *   10.500 → 10.5
     *   10.250 → 10.25
     *   10.125 → 10.125
     *
     * When a $unit is given it is appended ("10 pcs", "1.5 kg", "1 L").
     */
    function format_quantity($qty, ?string $unit = null): string
    {
        $qty = (float) $qty;

        $formatted = rtrim(rtrim(number_format($qty, 3), '0'), '.');
        if ($formatted === '' || $formatted === '-' || $formatted === '-0') {
            $formatted = '0';
        }

        return $unit ? $formatted.' '.$unit : $formatted;
    }
}

if (! function_exists('placeholder_image')) {
    function placeholder_image(): string
    {
        return asset('storage/placeholder.jpg');
    }
}

if (! function_exists('product_image')) {
    /**
     * Return the best available product image URL (medium size or placeholder).
     */
    function product_image(Product $product): string
    {
        return $product->image ?: placeholder_image();
    }
}

if (! function_exists('product_thumb')) {
    function product_thumb(Product $product): string
    {
        return $product->image_thumb ?: placeholder_image();
    }
}

if (! function_exists('format_status')) {
    /**
     * Format a status string for display (presentation layer only).
     *
     * Converts snake_case to Title Case with spaces.
     *   'picked_up'     → 'Picked Up'
     *   'on_the_way'    → 'On the Way'
     *   'confirmed'     → 'Confirmed'
     *   'delivered'     → 'Delivered'
     *   'cancelled'     → 'Cancelled'
     *   'pending'       → 'Pending'
     */
    function format_status(string $status): string
    {
        return ucwords(str_replace('_', ' ', $status));
    }
}

if (! function_exists('format_discount_percent')) {
    function format_discount_percent(float $original, float $selling): int
    {
        if ($original <= 0 || $selling >= $original) {
            return 0;
        }

        return (int) round((1 - $selling / $original) * 100);
    }
}
