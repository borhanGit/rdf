<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTodaysDealBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'image_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'active' => ['nullable', 'boolean'],
            'link' => ['nullable', 'url', 'max:255'],
        ];
    }
}
