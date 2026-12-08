<?php

namespace App\Support;

class Currency
{
    public static function idr(float|int|string|null $amount): string
    {
        $numeric = (int) round((float) ($amount ?? 0));
        $prefix = $numeric < 0 ? '-Rp ' : 'Rp ';

        return $prefix . number_format(abs($numeric), 0, ',', '.');
    }

    public static function parseIdr(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (int) round($value);
        }

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        // Only allow optional currency prefix (Rp), optional minus sign, digits, spaces, dots, and commas
        if (preg_match('/^(?:(?:-?\s*(?:Rp\.?)?\s*)|(?:(?:Rp\.?)?\s*-?\s*))[\d.,\s]+$/i', $trimmed) !== 1) {
            return null;
        }

        if (preg_match('/^-?\d+\.\d{1,2}$/', $trimmed) === 1) {
            return (int) round((float) $trimmed);
        }

        $isNegative = str_contains($trimmed, '-');
        $digits = preg_replace('/\D/', '', $trimmed);
        if ($digits === null || $digits === '' || strlen($digits) > 15) {
            return null;
        }

        $parsed = (int) $digits;

        return $isNegative ? -$parsed : $parsed;
    }
}
