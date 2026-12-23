<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaregiverAccess extends Model
{
    protected $table = 'caregiver_accesses';

    // What a caregiver may do with a family member's records.
    public const PERMISSIONS = [
        'view' => 'View only',
        'edit' => 'View and edit',
    ];

    protected $fillable = ['family_member_id', 'user_id', 'granted_by_user_id', 'permission'];

    public function familyMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class);
    }

    // The caregiver.
    public function caregiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by_user_id');
    }

    public function permissionLabel(): string
    {
        return self::PERMISSIONS[$this->permission] ?? $this->permission;
    }

    public function canEdit(): bool
    {
        return $this->permission === 'edit';
    }
}
