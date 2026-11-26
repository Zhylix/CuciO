<?php

namespace App\Http\Requests\Concerns;

use App\Support\Currency;

trait ParsesRupiahInput
{
    protected function normalizeRupiahFields(array $fields): void
    {
        $merged = [];

        foreach ($fields as $field) {
            if ($this->has($field)) {
                $merged[$field] = Currency::parseIdr($this->input($field));
            }
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }
}
