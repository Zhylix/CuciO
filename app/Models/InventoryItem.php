<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasImage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryItem extends Model
{
    use Auditable, HasFactory, HasImage, SoftDeletes;

    /** @var array<string, array<string, string>> */
    public const UNIT_GROUPS = [
        'liquid' => [
            'ml' => 'Mililiter (ml)',
            'L' => 'Liter (L)',
            'galon' => 'Galon',
            'botol' => 'Botol',
            'jerigen' => 'Jerigen',
        ],
        'weight' => [
            'gram' => 'Gram (g)',
            'kg' => 'Kilogram (kg)',
        ],
        'unit' => [
            'pcs' => 'Pcs / Buah',
            'unit' => 'Unit',
            'lembar' => 'Lembar',
            'pack' => 'Pack / Bungkus',
            'box' => 'Box / Dus',
            'roll' => 'Roll / Gulung',
            'set' => 'Set',
        ],
    ];

    protected $fillable = [
        'sku',
        'name',
        'unit',
        'current_stock',
        'min_stock',
        'unit_cost',
        'supplier_id',
        'image_path',
        'is_active',
        'sheet_row_id',
    ];

    protected function casts(): array
    {
        return [
            'current_stock' => 'decimal:2',
            'min_stock' => 'decimal:2',
            'unit_cost' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isLowStock(): bool
    {
        return (float) $this->current_stock <= (float) $this->min_stock;
    }
}
