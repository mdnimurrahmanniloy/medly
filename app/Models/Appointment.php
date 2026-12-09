<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    // Two appointments for the same person must be at least this far apart.
    public const CLASH_MINUTES = 30;

    protected $fillable = [
        'family_member_id',
        'title',
        'appointment_at',
        'location',
        'notes',
    ];

    protected $casts = [
        'appointment_at' => 'datetime',
    ];

    public function familyMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class);
    }

    // The appointment this one would clash with, or null.
    // Exactly 30 minutes apart is allowed. Closer than that is a clash.
    public static function clashingWith(int $memberId, Carbon $at, ?int $ignoreId = null): ?self
    {
        return static::where('family_member_id', $memberId)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->where('appointment_at', '>', $at->copy()->subMinutes(self::CLASH_MINUTES))
            ->where('appointment_at', '<', $at->copy()->addMinutes(self::CLASH_MINUTES))
            ->orderBy('appointment_at')
            ->first();
    }
}
