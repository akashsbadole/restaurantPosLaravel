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
            'tax_regime' => ['required', 'in:gst_intra,gst_inter,vat,none'],
            'gstin' => ['nullable', 'string', 'max:15', 'regex:/^[0-9A-Z]{15}$/'],
            'upi_id' => ['nullable', 'string', 'max:128'],
            'upi_name' => ['nullable', 'string', 'max:120'],
            'receipt_address' => ['nullable', 'string', 'max:500'],
            'receipt_phone' => ['nullable', 'string', 'max:30'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
        ];
    }
}
