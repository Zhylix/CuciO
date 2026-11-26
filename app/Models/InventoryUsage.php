<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryUsage extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'usage_date',
        'inventory_item_id',
        'quantity',
        'notes',
        'user_id',
        'sheet_row_id',
    ];

    protected function casts(): array
    {
        return [
            'usage_date' => 'date',
            'quantity' => 'decimal:2',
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
