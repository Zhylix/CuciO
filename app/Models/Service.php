<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasImage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use Auditable, HasFactory, HasImage, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'vehicle_type_id',
        'is_addon',
        'price',
        'estimated_minutes',
        'description',
        'image_path',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_addon' => 'boolean',
            'price' => 'integer',
            'estimated_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(ServiceRecipe::class);
    }

    public function servicePrices(): HasMany
    {
        return $this->hasMany(ServicePrice::class);
    }

    public function priceForVehicleType(?int $vehicleTypeId): int
    {
        if ($vehicleTypeId) {
            $match = $this->servicePrices()
                ->where('vehicle_type_id', $vehicleTypeId)
                ->where('is_active', true)
                ->first();

            if ($match) {
                return (int) $match->price;
            }
        }

        return (int) $this->price;
    }

    public function priceRequests(): HasMany
    {
        return $this->hasMany(ServicePriceRequest::class);
    }
}
