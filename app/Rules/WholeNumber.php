<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validates that a numeric value has no decimal places.
 * Used for price/amount fields where Bangladeshi Taka does not use paisa.
 */
class WholeNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return; // Let the 'numeric' rule handle non-numeric values.
        }

        if ((float) $value != (int) $value) {
            $fail('The :attribute must be a whole number without decimals.');
        }
    }
}
