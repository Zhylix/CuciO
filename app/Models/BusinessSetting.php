<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class BusinessSetting extends Model
{
    use Auditable;

    protected $fillable = [
        'business_name',
        'tagline',
        'address',
        'phone',
        'receipt_footer',
    ];

    public static function current(): self
    {
        return static::query()->first() ?? new static();
    }
}
