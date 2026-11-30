<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\WholeNumber;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Customer edit (CustomerController::update). Rules moved verbatim from the
 * controller's inline validation; adds previous_due — the carried-over
 * receivable set on adoption (§3, §10.6).
 */
class CustomerUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Mirrors the controller's abort_if — runs before validation so a
        // non-customer id still gets 403 rather than 422.
        $customer = $this->route('customer');

        return $customer instanceof User && ! $customer->is_admin;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email,'.$this->route('customer')->id],
            'phone' => ['required', 'string', 'max:30', 'unique:users,phone,'.$this->route('customer')->id, 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'sms_reminders_enabled' => ['nullable', 'boolean'],
            // Whole taka, column is decimal(12,2) — cap at its precision.
            'previous_due' => ['nullable', 'numeric', 'min:0', 'max:99999999999.99', new WholeNumber],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Customer name is required.',
            'name.max' => 'Customer name is too long.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email address is already registered.',
            'phone.required' => 'Phone number is required.',
            'phone.unique' => 'This phone number is already registered.',
            'phone.regex' => 'Please enter a valid phone number (7-30 digits).',
            'address.max' => 'Address is too long.',
            'previous_due.min' => 'Previous due cannot be negative.',
            'previous_due.numeric' => 'Previous due must be a number.',
            'previous_due.max' => 'Previous due is too large.',
        ];
    }
}
