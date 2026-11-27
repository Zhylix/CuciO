<?php

namespace App\Http\Requests\Inventory;

use App\Http\Requests\Concerns\ParsesRupiahInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockMovementRequest extends FormRequest
{
    use ParsesRupiahInput;

    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['owner', 'manager', 'stock_keeper']) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeRupiahFields(['unit_cost']);
    }

    public function rules(): array
    {
        return [
            'inventory_item_id' => ['required', 'exists:inventory_items,id'],
            'type' => ['required', 'string', Rule::in(['purchase', 'usage', 'adjustment'])],
            'quantity' => ['required', 'numeric', 'not_in:0'],
            'unit_cost' => [
                Rule::requiredIf(fn () => $this->input('type') === 'purchase'),
                'nullable',
                'integer',
                Rule::when($this->input('type') === 'purchase', ['min:1'], ['min:0']),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
