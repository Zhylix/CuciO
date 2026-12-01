<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExpenseCategory extends Model
{
    use Auditable, HasFactory, SoftDeletes;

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

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public static function releaseTrashedCode(string $code): void
    {
        $trashed = static::onlyTrashed()
            ->where('code', $code)
            ->lockForUpdate()
            ->first();

        if (! $trashed) {
            return;
        }

        $suffix = '__DEL_'.$trashed->id;
        $maxPrefixLength = max(0, 40 - strlen($suffix));
        $archivedCode = substr($trashed->code, 0, $maxPrefixLength).$suffix;

        $attempt = 1;
        while (static::withTrashed()->where('code', $archivedCode)->exists()) {
            $extraSuffix = $suffix.'_'.$attempt;
            $maxPrefixLength = max(0, 40 - strlen($extraSuffix));
            $archivedCode = substr($trashed->code, 0, $maxPrefixLength).$extraSuffix;
            $attempt++;
        }

        $trashed->forceFill(['code' => $archivedCode])->saveQuietly();
    }
}
