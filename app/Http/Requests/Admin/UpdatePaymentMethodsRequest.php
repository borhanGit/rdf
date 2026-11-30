<?php

namespace App\Http\Requests\Admin;

use App\Rules\WholeNumber;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentMethodsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment_methods' => ['nullable', 'array'],
            'payment_methods.*' => ['string'],
            'cod_charge_inside' => ['nullable', 'numeric', 'min:0', new WholeNumber],
            'cod_charge_outside' => ['nullable', 'numeric', 'min:0', new WholeNumber],
        ];
    }
}
