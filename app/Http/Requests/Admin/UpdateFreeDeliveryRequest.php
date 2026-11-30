<?php

namespace App\Http\Requests\Admin;

use App\Rules\WholeNumber;
use Illuminate\Foundation\Http\FormRequest;

class UpdateFreeDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'free_delivery_rule1_enabled' => ['nullable', 'boolean'],
            'free_delivery_min_amount' => ['nullable', 'numeric', 'min:0', new WholeNumber],
            'free_delivery_rule2_enabled' => ['nullable', 'boolean'],
            'free_delivery_start_date' => ['nullable', 'date'],
            'free_delivery_end_date' => ['nullable', 'date', 'after_or_equal:free_delivery_start_date'],
        ];
    }
}
