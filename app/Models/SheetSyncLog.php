<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SheetSyncLog extends Model
{
    protected $fillable = [
        'job_name',
        'tab_name',
        'action',
        'status',
        'rows_affected',
        'retry_count',
        'error_message',
        'payload',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'rows_affected' => 'integer',
            'payload' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
