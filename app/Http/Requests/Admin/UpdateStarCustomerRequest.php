<?php

namespace App\Http\Requests\Admin;

use App\Rules\WholeNumber;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStarCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The route is already gated by the `admin` middleware.
        return true;
    }

    public function rules(): array
    {
        return [
            'star_customer_enabled' => ['nullable', 'boolean'],
            'star_customer_threshold' => ['required', 'numeric', 'min:0', new WholeNumber],
            'star_customer_discount_type' => ['required', 'in:percentage,flat'],
            'star_customer_discount_value' => ['required', 'numeric', 'min:0', new WholeNumber],
        ];
    }
}
