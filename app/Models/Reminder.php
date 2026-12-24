<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reminder extends Model
{
    // A dose counts as "due now" for this long after its time.
    public const DUE_WINDOW_MINUTES = 60;

    // An alert is still sent this long after the dose time (for example if the
    // computer was off for a while). After that the dose is simply skipped.
    public const CATCH_UP_MINUTES = 120;

    protected $fillable = ['medication_id', 'dose_time', 'last_notified_on'];

    protected $casts = [
        'last_notified_on' => 'date',
    ];

    public function medication(): BelongsTo
    {
        return $this->belongsTo(Medication::class);
    }

    // F17: what was answered for each day (taken or missed).
    public function logs(): HasMany
    {
        return $this->hasMany(DoseLog::class);
    }

    // Only reminders of medicines that are active today.
    public function scopeForActiveMedicines(Builder $query): Builder
    {
        return $query->whereHas('medication', function ($medicine) {
            $medicine->whereNull('stopped_at')
                ->whereDate('start_date', '<=', today())
                ->where(function ($inner) {
                    $inner->whereNull('end_date')->orWhereDate('end_date', '>=', today());
                });
        });
    }

    // "09:30" becomes 570 (minutes since midnight).
    public static function minutesOfDay(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return $hours * 60 + $minutes;
    }

    private function minutesSinceDose(): int
    {
        $now = (int) now()->format('G') * 60 + (int) now()->format('i');

        return $now - self::minutesOfDay($this->dose_time);
    }

    // "upcoming", "due" (within the next hour after the time), or "passed".
    public function todayStatus(): string
    {
        $since = $this->minutesSinceDose();

        if ($since < 0) {
            return 'upcoming';
        }

        return $since < self::DUE_WINDOW_MINUTES ? 'due' : 'passed';
    }

    // The rule for creating an alert: the time has come, it is not too late,
    // and today's alert has not been sent yet.
    public function shouldNotifyNow(): bool
    {
        $since = $this->minutesSinceDose();

        if ($since < 0 || $since >= self::CATCH_UP_MINUTES) {
            return false;
        }

        return $this->last_notified_on === null || $this->last_notified_on->lt(today());
    }

    // For example "8:00 AM" for display.
    public function timeText(): string
    {
        return date('g:i A', strtotime($this->dose_time));
    }
}
