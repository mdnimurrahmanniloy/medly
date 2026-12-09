<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vaccine extends Model
{
    // Days of grace after the due age before a missing dose counts as overdue.
    public const GRACE_WEEKS = 4;

    protected $fillable = ['name', 'due_age_weeks', 'note'];

    public function records(): HasMany
    {
        return $this->hasMany(VaccinationRecord::class);
    }

    // "given", "overdue", "due", or "upcoming" for a person of this age.
    public function statusFor(int $ageInWeeks, bool $given): string
    {
        if ($given) {
            return 'given';
        }

        if ($ageInWeeks >= $this->due_age_weeks + self::GRACE_WEEKS) {
            return 'overdue';
        }

        if ($ageInWeeks >= $this->due_age_weeks) {
            return 'due';
        }

        return 'upcoming';
    }

    // For example "6 weeks" or "9 months".
    public function dueAgeText(): string
    {
        if ($this->due_age_weeks === 0) {
            return 'At birth';
        }

        if ($this->due_age_weeks >= 26) {
            return round($this->due_age_weeks / 4.345) . ' months';
        }

        return $this->due_age_weeks . ' weeks';
    }
}
