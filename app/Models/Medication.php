<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        'drug_class_id',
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

    public function drugClass(): BelongsTo
    {
        return $this->belongsTo(DrugClass::class);
    }

    // Dose times for this medicine (Sprint 3, F16).
    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    // A medicine is active until it is stopped or its end date has passed.
    public function isActive(): bool
    {
        if ($this->stopped_at !== null) {
            return false;
        }

        return $this->end_date === null || $this->end_date->copy()->endOfDay()->isFuture();
    }

    // Warns when the medicine matches a recorded allergy, either by the
    // same drug class or by name. Returns the warning text, or null.
    public function allergyWarning(): ?string
    {
        $member = $this->familyMember;
        $medicine = Str::lower($this->name);

        foreach ($member->allergies as $allergy) {
            // 1. Same drug class (the stronger check).
            if ($this->drug_class_id !== null && $allergy->drug_class_id === $this->drug_class_id) {
                $className = optional($this->drugClass)->name ?? 'the same class';

                return "Warning: {$member->name} has a recorded allergy to {$allergy->name}, "
                    . "and {$this->name} is in the same drug class ({$className}). "
                    . 'Check with a doctor before using it.';
            }

            // 2. Same name.
            $allergen = Str::lower($allergy->name);

            if (Str::contains($medicine, $allergen) || Str::contains($allergen, $medicine)) {
                return "Warning: {$member->name} has a recorded allergy to {$allergy->name}. "
                    . "Check with a doctor before using {$this->name}.";
            }
        }

        return null;
    }
}
