<?php

namespace App\Http\Requests\PurchaseOrder;

use Illuminate\Foundation\Http\FormRequest;

class ReviewPurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth('api')->user();

        return $user !== null && $user->section === 'admin_office';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:approved,cancelled'],
            'admin_remarks' => ['required_if:status,cancelled', 'nullable', 'string', 'min:3', 'max:1500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'admin_remarks.required_if' => 'Admin remarks explaining the rejection are required when cancelling a Purchase Order.',
        ];
    }
}
