<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'expense_date',
        'expense_category_id',
        'category',
        'description',
        'amount',
        'payment_method',
        'is_commission_payout',
        'paid_by',
        'receipt_path',
        'reference_type',
        'reference_id',
        'user_id',
        'notes',
        'sheet_row_id',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'integer',
            'is_commission_payout' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class);
    }
}
