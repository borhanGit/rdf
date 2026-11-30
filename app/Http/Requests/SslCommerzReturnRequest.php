<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the val_id SSLCommerz sends back on the return/IPN callbacks.
 * The payload itself is NEVER trusted — it is only used to look up the
 * transaction, which is then re-verified server-side against the
 * SSLCommerz validation API (verify-first rule).
 */
class SslCommerzReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'val_id' => ['required', 'string', 'max:128'],
        ];
    }
}
