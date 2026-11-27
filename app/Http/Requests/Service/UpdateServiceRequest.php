<?php

namespace App\Http\Requests\Service;

use App\Http\Requests\Concerns\ParsesRupiahInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceRequest extends FormRequest
{
    use ParsesRupiahInput;

    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['owner', 'manager']) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeRupiahFields(['price']);
    }

    public function rules(): array
    {
        $serviceId = $this->route('service')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:40', Rule::unique('services', 'code')->ignore($serviceId)],
            'vehicle_type_id' => ['nullable', 'exists:vehicle_types,id'],
            'is_addon' => ['nullable', 'boolean'],
            'price' => ['required', 'integer', 'min:1'],
            'price_change_reason' => ['nullable', 'string', 'max:500'],
            'estimated_minutes' => ['required', 'integer', 'min:5', 'max:600'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'recipes' => ['nullable', 'array'],
            'recipes.*.inventory_item_id' => ['nullable', 'exists:inventory_items,id'],
            'recipes.*.quantity_used' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
