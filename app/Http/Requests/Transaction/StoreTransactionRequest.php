<?php

namespace App\Http\Requests\Transaction;

use App\Http\Requests\Concerns\ParsesRupiahInput;
use App\Models\VehicleType;
use App\Rules\IndonesianPlateNumber;
use App\Support\Currency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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

        if ($this->filled('plate_number') && is_string($this->input('plate_number'))) {
            $this->merge([
                'plate_number' => IndonesianPlateNumber::normalize($this->input('plate_number')),
            ]);
        }

        if (is_array($this->input('custom_addons'))) {
            $normalizedAddons = [];
            foreach ($this->input('custom_addons') as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $name = isset($row['name']) && is_string($row['name']) ? trim($row['name']) : '';
                $rawPrice = $row['price'] ?? null;
                $parsedPrice = Currency::parseIdr($rawPrice);

                // Ignore completely blank rows left in the form
                if ($name === '' && ($rawPrice === null || $rawPrice === '' || $parsedPrice === 0)) {
                    continue;
                }

                $normalizedAddons[] = [
                    'type' => ($row['type'] ?? 'addon') === 'deduction' ? 'deduction' : 'addon',
                    'name' => $name,
                    'price' => $parsedPrice,
                    'quantity' => isset($row['quantity']) && $row['quantity'] !== '' ? (int) $row['quantity'] : 1,
                ];
            }

            $this->merge([
                'custom_addons' => $normalizedAddons,
            ]);
        }
    }

    public function rules(): array
    {
        $displayTz = (string) config('app.display_timezone', 'Asia/Jakarta');
        $isElevated = $this->user()?->hasAnyRole(['owner', 'manager']) ?? false;
        $minDate = now($displayTz)->subDays($isElevated ? 365 : 30)->toDateString();
        $maxDate = now($displayTz)->endOfDay()->toDateTimeString();

        return [
            'transaction_at' => ['nullable', 'date', 'after_or_equal:'.$minDate, 'before_or_equal:'.$maxDate],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'save_as_customer' => ['nullable', 'boolean'],
            'plate_number' => ['nullable', 'string', 'max:15', new IndonesianPlateNumber],
            'vehicle_type_id' => ['nullable', Rule::exists('vehicle_types', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'washer_id' => ['nullable', Rule::exists('washers', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'wash_status' => ['nullable', 'string', Rule::in(['waiting', 'washing', 'ready', 'completed'])],
            'payment_status' => ['required', 'string', Rule::in(['unpaid', 'paid'])],
            'payment_method' => ['required', 'string', Rule::in(['cash', 'qris', 'transfer', 'debit'])],
            'allow_unpaid_completion' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
            'discount_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'discount_reason' => [
                Rule::requiredIf(fn () => (int) $this->input('discount_amount', 0) > 0),
                'nullable',
                'string',
                'min:5',
                'max:500',
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['nullable', 'array', 'max:100'],
            'items.*.service_id' => ['required', Rule::exists('services', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'items.*.washer_id' => ['nullable', Rule::exists('washers', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'custom_addons' => ['nullable', 'array', 'max:50'],
            'custom_addons.*.type' => ['nullable', 'string', Rule::in(['addon', 'deduction'])],
            'custom_addons.*.name' => ['required', 'string', 'max:150'],
            'custom_addons.*.price' => ['required', 'integer', 'min:1', 'max:100000000'],
            'custom_addons.*.quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $items = $this->input('items', []);
            if (is_array($items) && count($items) > 0) {
                return;
            }

            $customAddons = $this->input('custom_addons', []);
            $hasPositiveAddon = is_array($customAddons) && collect($customAddons)->contains(
                fn ($row): bool => is_array($row) && ($row['type'] ?? 'addon') !== 'deduction'
            );
            if ($hasPositiveAddon) {
                return;
            }

            $vehicleTypeId = $this->input('vehicle_type_id');
            $hasVehiclePrice = $vehicleTypeId
                && ((VehicleType::with('basePriceService')->find($vehicleTypeId)?->price ?? 0) > 0);

            if (! $hasVehiclePrice) {
                $validator->errors()->add('items', 'Pilih minimal 1 layanan, add-on, atau tipe kendaraan yang memiliki tarif.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'transaction_at.date' => 'Format tanggal & waktu transaksi tidak valid.',
            'discount_reason.required' => 'Alasan diskon wajib diisi apabila memberikan diskon.',
            'discount_reason.min' => 'Alasan diskon minimal 5 karakter.',
            'discount_amount.integer' => 'Nominal diskon harus berupa angka bulat.',
            'discount_amount.min' => 'Nominal diskon tidak boleh negatif.',
            'custom_addons.*.name.required' => 'Nama add-on wajib diisi.',
            'custom_addons.*.price.required' => 'Harga add-on wajib diisi.',
            'custom_addons.*.price.integer' => 'Harga add-on harus berupa angka bulat.',
            'custom_addons.*.price.min' => 'Harga add-on minimal Rp 1.',
        ];
    }
}
