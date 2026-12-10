<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class BusinessSetting extends Model
{
    use Auditable;

    public const CACHE_KEY = 'business_setting.current';

    protected $fillable = [
        'business_name',
        'logo_path',
        'tagline',
        'address',
        'phone',
        'receipt_footer',
    ];

    protected static function booted(): void
    {
        static::saved(static fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(static fn () => Cache::forget(self::CACHE_KEY));
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return asset('storage/' . ltrim($this->logo_path, '/'));
    }

    public static function current(): self
    {
        $cached = Cache::remember(self::CACHE_KEY, now()->addHours(12), static function (): ?self {
            return static::query()->first();
        });

        return $cached ?? new static();
    }
}
