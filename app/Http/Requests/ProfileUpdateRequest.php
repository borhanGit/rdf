<?php

namespace App\Http\Requests;

use App\Models\District;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($this->user()->id)],
            'phone' => ['required', 'string', 'max:30'],
            'division_id' => ['required', 'integer', 'exists:divisions,id'],
            'district_id' => ['required', 'integer', 'exists:districts,id'],
            'address' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:2048'],
        ];
    }

    public function withValidator($validator): void
    {
        // The district must actually belong to the selected division.
        $validator->after(function ($validator) {
            $divisionId = $this->input('division_id');
            $districtId = $this->input('district_id');

            if (! $validator->errors()->any() && $divisionId && $districtId) {
                $belongsTo = District::where('id', $districtId)
                    ->where('division_id', $divisionId)
                    ->exists();

                if (! $belongsTo) {
                    $validator->errors()->add('district_id', 'The selected district does not belong to the selected division.');
                }
            }
        });
    }
}
