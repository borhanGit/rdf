<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHelpSupportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'help_faqs' => ['required', 'array', 'min:1'],
            'help_faqs.*.q' => ['required', 'string', 'max:200'],
            'help_faqs.*.a' => ['required', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'help_faqs.*.q' => 'question',
            'help_faqs.*.a' => 'answer',
        ];
    }
}
