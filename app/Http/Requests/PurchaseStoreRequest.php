<?php

namespace App\Http\Requests;

use App\Rules\WholeNumber;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Purchase recording (PurchaseController::store). Rules moved verbatim from
 * the inline validation.
 */
class PurchaseStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'in:normal,custom'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.product_name' => ['nullable', 'string', 'max:255'],
            'items.*.product_stock_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.unit' => ['nullable', 'string', 'in:pc,kg,ltr,dozen'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0', new WholeNumber],
            'paid_amount' => ['nullable', 'numeric', 'min:0', new WholeNumber],
            'purchase_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $type = $this->input('type', 'normal');
            $items = $this->input('items', []);

            foreach ($items as $idx => $item) {
                if ($type === 'normal' && empty($item['product_id'])) {
                    $validator->errors()->add("items.{$idx}.product_id", 'Product is required for normal purchases.');
                }
                if ($type === 'custom' && empty($item['product_name'])) {
                    $validator->errors()->add("items.{$idx}.product_name", 'Item name is required for custom purchases.');
                }
            }
        });
    }
}
