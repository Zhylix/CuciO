<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class BusinessSetting extends Model
{
    use Auditable;

    protected $fillable = [
        'business_name',
        'logo_path',
        'tagline',
        'address',
        'phone',
        'receipt_footer',
    ];

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return asset('storage/' . ltrim($this->logo_path, '/'));
    }

    public static function current(): self
    {
        return static::query()->first() ?? new static();
    }
}
