<?php

namespace App\Http\Requests\Sales;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreSalesInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth('api')->user();

        return $user !== null && $user->section === 'sales';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'invoice_type' => ['required', 'in:simplified_b2c,standard_b2b'],
            'customer_name' => ['required', 'string', 'min:2', 'max:150'],
            'customer_vat_number' => [
                'required_if:invoice_type,standard_b2b',
                'nullable',
                'string',
                'min:10',
                'max:32',
            ],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_vat_number.required_if' => 'Customer VAT Number is required for Standard B2B tax invoices.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $items = $this->input('items', []);
            if (! is_array($items) || empty($items)) {
                return;
            }

            $productIds = collect($items)->pluck('product_id')->filter()->unique()->all();
            $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

            foreach ($items as $index => $item) {
                $productId = $item['product_id'] ?? null;
                $product = $productId ? $products->get($productId) : null;
                if (! $product) {
                    continue;
                }

                if (! $product->is_sellable) {
                    $validator->errors()->add(
                        "items.{$index}.product_id",
                        "{$product->sku} ({$product->name_en}) is not marked as sellable."
                    );
                }

                if ($product->selling_price === null || (float) $product->selling_price <= 0) {
                    $validator->errors()->add(
                        "items.{$index}.product_id",
                        "{$product->sku} does not have a valid selling price configured."
                    );
                }
            }
        });
    }
}
