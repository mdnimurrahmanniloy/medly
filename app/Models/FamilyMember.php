<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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

    // Sprint 4: caregivers
    public function caregiverAccesses(): HasMany
    {
        return $this->hasMany(CaregiverAccess::class);
    }

    // "12 weeks old", "8 months old" or "34 years old". A baby is never "0 years old".
    public function ageText(): string
    {
        $years = $this->date_of_birth->age;
        $months = (int) $this->date_of_birth->diffInMonths(now());

        [$number, $unit] = match (true) {
            $years >= 2 => [$years, 'year'],
            $months >= 4 => [$months, 'month'],
            default => [$this->ageInWeeks(), 'week'],
        };

        return $number . ' ' . $unit . ($number === 1 ? '' : 's') . ' old';
    }

    // Age in whole weeks, used for the vaccination schedule.
    public function ageInWeeks(): int
    {
        return (int) floor(abs($this->date_of_birth->diffInDays(now())) / 7);
    }

    // ---------------------------------------------------------------
    // Who may do what (F5 Caregiver Permissions).
    // Every controller asks these methods, so the rules live in one place.
    //   owner: the person who created the family member. Can do everything.
    //   edit:  a caregiver who may view and change records.
    //   view:  a caregiver who may only look.
    // ---------------------------------------------------------------

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    // "owner", "edit", "view", or null when the user has no access.
    public function permissionFor(User $user): ?string
    {
        if ($this->isOwnedBy($user)) {
            return 'owner';
        }

        return $this->caregiverAccesses()->where('user_id', $user->id)->value('permission');
    }

    // May this user look at the records?
    public function isAccessibleBy(User $user): bool
    {
        return $this->permissionFor($user) !== null;
    }

    // May this user add, change or delete records?
    public function canEdit(User $user): bool
    {
        return in_array($this->permissionFor($user), ['owner', 'edit'], true);
    }

    // Family members this user may look at: their own and the ones shared with them.
    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function ($inner) use ($user) {
            $inner->where('user_id', $user->id)
                ->orWhereHas('caregiverAccesses', function ($access) use ($user) {
                    $access->where('user_id', $user->id);
                });
        });
    }

    // Family members this user may change.
    public function scopeEditableBy(Builder $query, User $user): Builder
    {
        return $query->where(function ($inner) use ($user) {
            $inner->where('user_id', $user->id)
                ->orWhereHas('caregiverAccesses', function ($access) use ($user) {
                    $access->where('user_id', $user->id)->where('permission', 'edit');
                });
        });
    }

    // Only the members that other people shared with this user.
    public function scopeSharedWith(Builder $query, User $user): Builder
    {
        return $query->whereHas('caregiverAccesses', function ($access) use ($user) {
            $access->where('user_id', $user->id);
        });
    }
}
