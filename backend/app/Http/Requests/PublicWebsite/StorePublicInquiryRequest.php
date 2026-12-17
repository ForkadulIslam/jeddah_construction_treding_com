<?php

namespace App\Http\Requests\PublicWebsite;

use Illuminate\Foundation\Http\FormRequest;

class StorePublicInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'inquiry_type' => ['required', 'in:quote,contact,consultation'],
            'full_name' => ['required', 'string', 'max:120'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'service_interest' => ['nullable', 'string', 'max:120'],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }
}
