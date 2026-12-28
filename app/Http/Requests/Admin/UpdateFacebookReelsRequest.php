<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFacebookReelsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'enable_fb_reels' => ['nullable', 'boolean'],
            'fb_page_id' => ['nullable', 'required_if:enable_fb_reels,1', 'string', 'max:100'],
            'fb_page_access_token' => ['nullable', 'required_if:enable_fb_reels,1', 'string', 'max:1000'],
            'fb_reels_limit' => ['required', 'integer', 'min:1', 'max:24'],
        ];
    }

    public function messages(): array
    {
        return [
            'fb_page_id.required_if' => 'Facebook Page ID is required when Facebook Reels is enabled.',
            'fb_page_access_token.required_if' => 'Page Access Token is required when Facebook Reels is enabled.',
        ];
    }
}
