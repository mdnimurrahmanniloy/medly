<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FamilyMember extends Model
{
    protected $fillable = ['user_id', 'name', 'relationship', 'date_of_birth'];

    protected $casts = [
        'date_of_birth' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function healthProfile(): HasOne
    {
        return $this->hasOne(HealthProfile::class);
    }

    public function allergies(): HasMany
    {
        return $this->hasMany(Allergy::class);
    }

    public function conditions(): HasMany
    {
        return $this->hasMany(Condition::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    // Sprint 2
    public function medications(): HasMany
    {
        return $this->hasMany(Medication::class);
    }

    public function medicalDocuments(): HasMany
    {
        return $this->hasMany(MedicalDocument::class);
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(Measurement::class);
    }

    // Sprint 3
    public function vaccinationRecords(): HasMany
    {
        return $this->hasMany(VaccinationRecord::class);
    }

    public function testRequests(): HasMany
    {
        return $this->hasMany(TestRequest::class);
    }

    public function shareSessions(): HasMany
    {
        return $this->hasMany(ShareSession::class);
    }

    // Age in whole weeks, used for the vaccination schedule.
    public function ageInWeeks(): int
    {
        return (int) floor(abs($this->date_of_birth->diffInDays(now())) / 7);
    }

    // One place that decides who may open this member's records.
    // Today only the owner can. In Sprint 4 (F5 Caregiver Permissions)
    // this single method is extended, so every controller keeps working.
    public function isAccessibleBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }
}
