<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Washer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'phone',
        'commission_type',
        'commission_value',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'commission_value' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function calculateCommission(int $totalAmount): int
    {
        $safeTotal = max(0, $totalAmount);

        if ($safeTotal === 0) {
            return 0;
        }

        if ($this->commission_type === 'fixed') {
            $raw = max(0, (int) $this->commission_value);

            return min($raw, $safeTotal);
        }

        $percentage = min(100, max(0, (int) $this->commission_value));
        $raw = (int) round(($safeTotal * $percentage) / 100);

        return min($raw, $safeTotal);
    }
}
