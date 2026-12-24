<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TestRequest extends Model
{
    // Same default as the database, so a new test counts as pending straight away.
    protected $attributes = ['status' => 'pending'];

    protected $fillable = [
        'visit_id',
        'family_member_id',
        'test_name',
        'ordered_date',
        'expected_date',
        'status',
        'medical_document_id',
        'received_at',
        'notes',
    ];

    protected $casts = [
        'ordered_date' => 'date',
        'expected_date' => 'date',
        'received_at' => 'date',
    ];

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function familyMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(MedicalDocument::class, 'medical_document_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    // A pending test is overdue once its expected date has passed.
    public function isOverdue(): bool
    {
        return $this->isPending() && $this->expected_date->lt(today());
    }

    // "overdue", "pending", "received", or "dismissed" for the page.
    public function displayStatus(): string
    {
        return $this->isOverdue() ? 'overdue' : $this->status;
    }
}
