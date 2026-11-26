<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryAdjustment extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'adjustment_date',
        'inventory_item_id',
        'quantity_change',
        'reason',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'adjustment_date' => 'date',
            'quantity_change' => 'decimal:2',
        ];
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
