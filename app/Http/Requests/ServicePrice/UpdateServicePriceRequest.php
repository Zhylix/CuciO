<?php

namespace App\Http\Requests\ServicePrice;

use App\Http\Requests\Concerns\ParsesRupiahInput;
use Illuminate\Foundation\Http\FormRequest;

class UpdateServicePriceRequest extends FormRequest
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
            'price' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
