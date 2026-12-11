<?php

namespace App\Http\Requests\Transaction;

use App\Http\Requests\Concerns\ParsesRupiahInput;
use Illuminate\Foundation\Http\FormRequest;

class StoreTransactionAddonRequest extends FormRequest
{
    use ParsesRupiahInput;

    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['owner', 'manager', 'cashier']) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeRupiahFields(['price']);

        if (is_string($this->input('name'))) {
            $this->merge([
                'name' => trim($this->input('name')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'price' => ['required', 'integer', 'min:1', 'max:100000000'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama add-on wajib diisi.',
            'price.required' => 'Harga add-on wajib diisi.',
            'price.integer' => 'Harga add-on harus berupa angka bulat.',
            'price.min' => 'Harga add-on minimal Rp 1.',
            'quantity.integer' => 'Jumlah add-on harus berupa angka bulat.',
            'quantity.min' => 'Jumlah add-on minimal 1.',
        ];
    }
}
