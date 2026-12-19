<?php

namespace App\Http\Requests\PurchaseOrder;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth('api')->user();

        return $user !== null && in_array($user->section, ['construction', 'workshop', 'sales'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $section = auth('api')->user()?->section;

        return [
            'project_id' => [
                $section === 'construction' ? 'required' : 'nullable',
                'integer',
                'exists:projects,id',
            ],
            'job_order' => [
                $section === 'workshop' ? 'required' : 'nullable',
                'string',
                'max:120',
            ],
            'supplier_name' => ['required', 'string', 'min:2', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1500'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $user = auth('api')->user();
            if (! $user) {
                return;
            }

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

                if (! $product->is_purchasable) {
                    $validator->errors()->add(
                        "items.{$index}.product_id",
                        "{$product->sku} ({$product->name_en}) is not marked as purchasable."
                    );
                }

                $allowed = $product->allowed_sections ?? [];
                if (! in_array($user->section, $allowed, true)) {
                    $validator->errors()->add(
                        "items.{$index}.product_id",
                        "{$product->sku} is not allowed for the [{$user->section}] section."
                    );
                }
            }
        });
    }
}
