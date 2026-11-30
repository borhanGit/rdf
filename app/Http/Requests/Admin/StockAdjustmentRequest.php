<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Inventory stock adjustment (InventoryController::adjust). Rules moved
 * verbatim from the inline validation.
 */
class StockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'adjustment' => ['required', 'integer', 'not_in:0'],
        ];
    }
}
