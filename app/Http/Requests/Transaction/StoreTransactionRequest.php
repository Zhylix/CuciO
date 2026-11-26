<?php

namespace App\Http\Requests\Transaction;

use App\Http\Requests\Concerns\ParsesRupiahInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    use ParsesRupiahInput;

    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['owner', 'manager', 'cashier']) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeRupiahFields(['discount_amount']);
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['nullable', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'plate_number' => ['required', 'string', 'max:25'],
            'vehicle_type_id' => ['nullable', 'exists:vehicle_types,id'],
            'washer_id' => ['nullable', 'exists:washers,id'],
            'wash_status' => ['nullable', 'string', Rule::in(['waiting', 'washing', 'ready', 'completed'])],
            'payment_status' => ['required', 'string', Rule::in(['unpaid', 'paid'])],
            'payment_method' => ['required', 'string', Rule::in(['cash', 'qris', 'transfer', 'debit'])],
            'discount_amount' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['required', 'exists:services,id'],
            'items.*.washer_id' => ['nullable', 'exists:washers,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }
}
