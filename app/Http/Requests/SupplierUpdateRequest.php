<?php

namespace App\Http\Requests;

use App\Rules\WholeNumber;
use Illuminate\Foundation\Http\FormRequest;

class SupplierUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Same rules as SupplierController::store (name required, phone format
     * matching customers, address optional) plus previous_payable — the
     * carried-over payable set on adoption (§10.6).
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'address' => ['nullable', 'string', 'max:500'],
            // Whole taka, column is decimal(12,2) — cap at its precision.
            'previous_payable' => ['nullable', 'numeric', 'min:0', 'max:99999999999.99', new WholeNumber],
        ];
    }
}
