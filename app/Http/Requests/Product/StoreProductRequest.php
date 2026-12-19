<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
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
            'sku' => ['required', 'string', 'max:64', 'unique:products,sku'],
            'barcode' => ['nullable', 'string', 'max:64'],
            'name_en' => ['required', 'string', 'min:2', 'max:180'],
            'name_ar' => ['required', 'string', 'min:2', 'max:180'],
            'category' => ['required', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'item_type' => ['required', 'in:raw_material,consumable,trading_item,finished_good'],
            'unit' => ['required', 'string', 'max:32'],
            'purchase_price' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'selling_price' => ['required_if:is_sellable,true', 'nullable', 'numeric', 'min:0', 'max:10000000'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tax_category' => ['nullable', 'string', 'max:8'],
            'is_purchasable' => ['required', 'boolean'],
            'is_sellable' => ['required', 'boolean'],
            'allowed_sections' => ['required', 'array', 'min:1'],
            'allowed_sections.*' => ['in:construction,workshop,sales'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:1000000'],
            'specifications' => ['nullable', 'array'],
            'image_url' => ['nullable', 'string', 'max:255'],
            'initial_stock' => ['nullable', 'array'],
            'initial_stock.construction_site' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'initial_stock.workshop' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'initial_stock.sales_store' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'initial_stock.main_warehouse' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'selling_price.required_if' => 'Selling price is required when the item is marked as sellable.',
        ];
    }
}
