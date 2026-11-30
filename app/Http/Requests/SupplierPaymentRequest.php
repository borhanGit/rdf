<?php

namespace App\Http\Requests;

use App\Rules\WholeNumber;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Supplier payment (SupplierController::pay). Rules moved verbatim from the
 * inline validation; the dynamic max comes from the supplier's payable balance.
 */
class SupplierPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // The max depends on the supplier's current payable balance, which the
        // controller used to inject inline. Same rule, same source.
        $max = (float) $this->route('supplier')?->payableBalance();

        return [
            'amount' => ['required', 'numeric', 'min:0.01', 'max:'.$max, new WholeNumber],
            'date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
