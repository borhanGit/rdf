<?php

namespace App\Http\Requests;

use App\Rules\WholeNumber;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Supplier create (SupplierController::store). Rules moved verbatim from the
 * controller's inline validation; adds previous_payable — the carried-over
 * payable, for when it is known at registration time (§10.6).
 */
class SupplierStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // Same phone format rule as customers (QuickSaleController::quickAddCustomer).
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'address' => ['nullable', 'string', 'max:500'],
            // Whole taka, column is decimal(12,2) — cap at its precision.
            'previous_payable' => ['nullable', 'numeric', 'min:0', 'max:99999999999.99', new WholeNumber],
        ];
    }
}
