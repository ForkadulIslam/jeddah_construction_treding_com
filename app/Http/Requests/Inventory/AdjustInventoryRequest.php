<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class AdjustInventoryRequest extends FormRequest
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
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'section' => ['required', 'in:construction_site,workshop,sales_store,main_warehouse'],
            'type' => ['required', 'in:in,out,adjustment'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'notes' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }
}
