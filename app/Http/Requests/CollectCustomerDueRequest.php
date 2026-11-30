<?php

namespace App\Http\Requests;

use App\Rules\WholeNumber;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Collect Cash on the due-orders report page (ReportController::collectCash).
 * One amount is spread across the customer's oldest due orders, so the dynamic
 * max comes from the routed customer's full due balance — not a single order.
 */
class CollectCustomerDueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Mirrors SupplierPaymentRequest: the controller used to inject the
        // balance inline; the same number now drives the validation cap.
        $max = (float) $this->route('customer')?->dueBalance();

        return [
            'amount' => ['required', 'numeric', 'min:0.01', 'max:'.$max, new WholeNumber],
            'date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
