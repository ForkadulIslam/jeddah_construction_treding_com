<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class ConsumeMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth('api')->user();

        return $user !== null && in_array($user->section, ['construction', 'workshop'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $section = auth('api')->user()?->section;

        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:1000000'],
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
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
