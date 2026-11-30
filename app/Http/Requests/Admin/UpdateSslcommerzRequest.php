<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSslcommerzRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sslcommerz_enabled' => ['nullable', 'boolean'],
            'sslcommerz_store_id' => ['nullable', 'string', 'max:100'],
            'sslcommerz_store_passwd' => ['nullable', 'string', 'max:255'],
            'sslcommerz_sandbox' => ['nullable', 'boolean'],
        ];
    }
}
