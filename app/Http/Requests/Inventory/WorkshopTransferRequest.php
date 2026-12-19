<?php

namespace App\Http\Requests\Inventory;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class WorkshopTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth('api')->user();

        return $user !== null && $user->section === 'workshop';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'finished_product_id' => ['required', 'integer', 'exists:products,id'],
            'finished_quantity' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'job_order' => ['required', 'string', 'min:2', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'raw_materials' => ['required', 'array', 'min:1', 'max:20'],
            'raw_materials.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'raw_materials.*.quantity' => ['required', 'numeric', 'gt:0', 'max:100000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $finishedId = $this->input('finished_product_id');
            if ($finishedId) {
                $finished = Product::find($finishedId);
                if ($finished && $finished->item_type !== 'finished_good') {
                    $validator->errors()->add(
                        'finished_product_id',
                        'Selected target product must be a finished_good item.'
                    );
                }
            }

            foreach ($this->input('raw_materials', []) as $idx => $row) {
                if ((int) ($row['product_id'] ?? 0) === (int) $finishedId) {
                    $validator->errors()->add(
                        "raw_materials.{$idx}.product_id",
                        'Finished product cannot be listed as its own raw material.'
                    );
                }
            }
        });
    }
}
