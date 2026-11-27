<?php

namespace App\Http\Requests\ServicePrice;

use App\Http\Requests\Concerns\ParsesRupiahInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServicePriceRequest extends FormRequest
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
        return [
            'service_id' => ['required', 'exists:services,id'],
            'vehicle_type_id' => [
                'required',
                'exists:vehicle_types,id',
                Rule::unique('service_prices', 'vehicle_type_id')
                    ->where('service_id', $this->input('service_id'))
                    ->whereNull('deleted_at'),
            ],
            'price' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
