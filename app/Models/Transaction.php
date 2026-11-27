<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'invoice_number',
        'idempotency_key',
        'customer_id',
        'customer_name',
        'plate_number',
        'vehicle_type_id',
        'washer_id',
        'cashier_id',
        'wash_status',
        'payment_status',
        'payment_method',
        'subtotal',
        'discount_amount',
        'discount_reason',
        'discount_approved_by',
        'total_amount',
        'washer_commission',
        'stock_deducted',
        'notes',
        'transaction_at',
        'paid_at',
        'completed_at',
        'voided_at',
        'voided_by',
        'void_reason',
        'sheet_row_id',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'total_amount' => 'integer',
            'washer_commission' => 'integer',
            'stock_deducted' => 'boolean',
            'transaction_at' => 'datetime',
            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    public function washer(): BelongsTo
    {
        return $this->belongsTo(Washer::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function discountApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'discount_approved_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }
}
