<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['owner', 'manager', 'stock_keeper']) ?? false;
    }

    public function rules(): array
    {
        return [
            'adjustment_date' => ['required', 'date'],
            'inventory_item_id' => ['required', 'exists:inventory_items,id'],
            'quantity_change' => ['required', 'numeric', 'not_in:0'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
