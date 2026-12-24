<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoseLog extends Model
{
    protected $fillable = ['reminder_id', 'log_date', 'status', 'logged_at'];

    // log_date is kept as a plain "2026-12-10" text on purpose,
    // so it compares the same way in MySQL and in the tests.
    protected $casts = [
        'logged_at' => 'datetime',
    ];

    public function reminder(): BelongsTo
    {
        return $this->belongsTo(Reminder::class);
    }
}
