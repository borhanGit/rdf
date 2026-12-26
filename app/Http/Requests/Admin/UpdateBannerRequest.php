<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'url' => ['nullable', 'url', 'max:255'],
            'image' => [$this->isMethod('POST') ? 'required_without:image_media_id' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'image_media_id' => ['nullable', 'integer', 'exists:media,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Banner name is required.',
            'image.required' => 'Please choose a banner image.',
        ];
    }
}
