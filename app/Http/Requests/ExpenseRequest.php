<?php

namespace App\Http\Requests;

use App\Rules\WholeNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Business expense (MoneyController::storeExpense). Rules moved verbatim from
 * the inline validation, including the conditional description requirement.
 */
class ExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:0.01', new WholeNumber],
            'expense_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
            'staff_id' => [
                'nullable',
                'integer',
                'exists:staff,id',
                Rule::requiredIf($this->input('category') === 'Staff Salary'),
            ],
        ];
    }
}
