<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Visit extends Model
{
    protected $fillable = [
        'family_member_id',
        'doctor_name',
        'visit_date',
        'diagnosis',
        'notes',
        'status',
        'closed_at',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'closed_at' => 'datetime',
    ];

    public function familyMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class);
    }

    public function testRequests(): HasMany
    {
        return $this->hasMany(TestRequest::class);
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    // Tests that are still waiting for a report.
    public function pendingTests()
    {
        return $this->testRequests()->where('status', 'pending');
    }

    // The rule: a visit can only be closed when every test has been
    // received or dismissed.
    public function canBeClosed(): bool
    {
        return ! $this->isClosed() && ! $this->pendingTests()->exists();
    }

    // For example "Blood test, Chest X-ray", used in the message when closing is blocked.
    public function pendingTestNames(): string
    {
        return $this->pendingTests()->orderBy('test_name')->pluck('test_name')->join(', ');
    }
}
