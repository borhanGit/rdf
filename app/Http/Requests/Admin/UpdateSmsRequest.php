<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSmsRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The route is already gated by the `admin` middleware.
        return true;
    }

    public function rules(): array
    {
        return [
            'sms_enabled' => ['nullable', 'boolean'],
            'sms_first_reminder_days' => ['required', 'integer', 'in:7,15,30'],
            'sms_repeat_days' => ['required', 'integer', 'in:7,15,30'],
            'sms_template' => ['required', 'string', 'max:1000'],
            'sms_rate_per_sms' => ['nullable', 'numeric', 'min:0'],
            'sms_low_balance_alert' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'sms_first_reminder_days.in' => 'First reminder must be 7, 15 or 30 days.',
            'sms_repeat_days.in' => 'Remind again every must be 7, 15 or 30 days.',
            'sms_template.required' => 'The SMS message cannot be empty.',
        ];
    }
}
