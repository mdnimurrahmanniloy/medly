<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorProfile extends Model
{
    protected $fillable = [
        'user_id',
        'license_number',
        'status',
        'rejection_reason',
        'resubmit_count',
        'resubmitted_at',
    ];

    protected $casts = [
        'resubmitted_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Only a rejected doctor can send the registration again.
    public function canResubmit(): bool
    {
        return $this->status === 'rejected';
    }
}
