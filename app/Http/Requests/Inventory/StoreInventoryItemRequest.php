<?php

namespace App\Http\Requests\Inventory;

use App\Http\Requests\Concerns\ParsesRupiahInput;
use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryItemRequest extends FormRequest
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
            'sku' => ['required', 'string', 'max:50', 'unique:inventory_items,sku'],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:20'],
            'current_stock' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'unit_cost' => ['required', 'integer', 'min:0'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
