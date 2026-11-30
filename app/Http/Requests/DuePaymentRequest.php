<?php

namespace App\Http\Requests;

use App\Rules\WholeNumber;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Due payment collection (OrderController::collectDuePayment,
 * ReportController::payDue). Rules moved verbatim from the inline validation;
 * the dynamic max comes from the routed order's outstanding due.
 */
class DuePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Both routes bind {order}; cap the amount at its outstanding due
        // (the same inline max ReportController::payDue used).
        $max = (float) $this->route('order')?->due_amount;

        return [
            'amount' => ['required', 'numeric', 'min:0.01', 'max:'.$max, new WholeNumber],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
