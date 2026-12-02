<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class VehicleType extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function basePriceService(): HasOne
    {
        return $this->hasOne(Service::class)->where('code', 'like', 'VT_BASE_%');
    }

    public function getPriceAttribute(): int
    {
        return (int) ($this->basePriceService?->price ?? 0);
    }

    public function syncBasePrice(int $price): void
    {
        Service::withTrashed()->updateOrCreate(
            ['code' => 'VT_BASE_' . $this->id],
            [
                'name' => 'Tarif Dasar ' . $this->name,
                'vehicle_type_id' => $this->id,
                'is_addon' => false,
                'price' => max(0, $price),
                'estimated_minutes' => 30,
                'is_active' => false,
                'deleted_at' => null,
            ]
        );

        $this->unsetRelation('basePriceService');
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function servicePrices(): HasMany
    {
        return $this->hasMany(ServicePrice::class);
    }
}
