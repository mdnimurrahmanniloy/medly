<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Medication extends Model
{
    protected $fillable = [
        'family_member_id',
        'name',
        'dose',
        'start_date',
        'end_date',
        'prescriber',
        'stopped_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'stopped_at' => 'date',
    ];

    public function familyMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class);
    }

    // A medicine is active until it is stopped or its end date has passed.
    public function isActive(): bool
    {
        if ($this->stopped_at !== null) {
            return false;
        }

        return $this->end_date === null || $this->end_date->copy()->endOfDay()->isFuture();
    }

    // Basic allergy check by name (the drug-class check comes in a later sprint).
    // Returns a warning text, or null when nothing matches.
    public function allergyWarning(): ?string
    {
        $member = $this->familyMember;
        $medicine = Str::lower($this->name);

        foreach ($member->allergies as $allergy) {
            $allergen = Str::lower($allergy->name);

            if (Str::contains($medicine, $allergen) || Str::contains($allergen, $medicine)) {
                return "Warning: {$member->name} has a recorded allergy to {$allergy->name}. "
                    . "Check with a doctor before using {$this->name}.";
            }
        }

        return null;
    }
}
