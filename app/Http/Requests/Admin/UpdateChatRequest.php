<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'whatsapp_chat_enabled' => ['nullable', 'boolean'],
            'whatsapp_number' => ['nullable', 'required_if:whatsapp_chat_enabled,1', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'whatsapp_message' => ['nullable', 'string', 'max:255'],
            'messenger_chat_enabled' => ['nullable', 'boolean'],
            'messenger_username' => ['nullable', 'required_if:messenger_chat_enabled,1', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'whatsapp_number.required_if' => 'Please enter a WhatsApp number when WhatsApp chat is enabled.',
            'whatsapp_number.regex' => 'WhatsApp number may only contain digits, +, -, spaces, and parentheses.',
            'messenger_username.required_if' => 'Please enter a Facebook Page username or ID when Messenger chat is enabled.',
        ];
    }
}
