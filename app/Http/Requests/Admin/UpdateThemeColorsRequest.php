<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateThemeColorsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $hex = ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];

        return [
            'frontend_bg_color' => $hex,
            'frontend_text_color' => $hex,
            'topbar_bg_color' => $hex,
            'topbar_text_color' => $hex,
            'navbar_bg_color' => $hex,
            'navbar_text_color' => $hex,
            'footer_bg_color' => $hex,
            'footer_text_color' => $hex,
            'primary_brand_color' => $hex,
            'button_hover_color' => $hex,
            'secondary_card_bg' => $hex,
        ];
    }
}
