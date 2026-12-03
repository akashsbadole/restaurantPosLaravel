<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // role gate applied by route middleware
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'restaurant_name' => ['required', 'string', 'max:255'],
            'timezone' => ['required', 'string', 'max:64'],
            'currency' => ['required', 'string', 'size:3'],
            'tax_mode' => ['required', 'in:inclusive,exclusive'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'whatsapp_number' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+\-\s()]*$/'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
        ];
    }
}
