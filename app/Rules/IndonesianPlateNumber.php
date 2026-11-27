<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class IndonesianPlateNumber implements ValidationRule
{
    public const REGEX = '/^[A-Z]{1,2}\s?\d{1,4}\s?[A-Z]{0,3}$/';

    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        return (string) preg_replace('/\s+/', ' ', strtoupper($trimmed));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail(__('pos.invalid_plate_number'));

            return;
        }

        $normalized = self::normalize($value);

        if ($normalized === null || $normalized === '' || preg_match(self::REGEX, $normalized) !== 1) {
            $fail(__('pos.invalid_plate_number'));
        }
    }
}
