<?php

namespace App\Http\Requests;

use App\Rules\WholeNumber;
use Illuminate\Foundation\Http\FormRequest;

class StaffUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email,'.$this->route('staff')->user_id],
            'phone' => ['required', 'string', 'max:30', 'unique:users,phone,'.$this->route('staff')->user_id],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'salary_amount' => ['nullable', 'numeric', 'min:0', new WholeNumber],
        ];
    }
}
