<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'service_id',
        'washer_id',
        'service_name',
        'is_deduction',
        'unit_price',
        'quantity',
        'subtotal',
        'commission_amount',
    ];

    protected function casts(): array
    {
        return [
            'is_deduction' => 'boolean',
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'subtotal' => 'integer',
            'commission_amount' => 'integer',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function washer(): BelongsTo
    {
        return $this->belongsTo(Washer::class);
    }
}
