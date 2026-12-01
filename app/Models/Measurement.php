<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Measurement extends Model
{
    protected $fillable = [
        'family_member_id',
        'reference_range_id',
        'value',
        'measured_at',
        'status',
    ];

    protected $casts = [
        'value' => 'float',
        'measured_at' => 'datetime',
    ];

    public function familyMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class);
    }

    public function referenceRange(): BelongsTo
    {
        return $this->belongsTo(ReferenceRange::class);
    }

    public function isAbnormal(): bool
    {
        return $this->status !== 'normal';
    }

    // The text shown in the alert for an abnormal reading.
    public function alertMessage(): string
    {
        $range = $this->referenceRange;

        return "Abnormal reading for {$this->familyMember->name}: {$range->type} "
            . "{$this->value} {$range->unit} is {$this->status} (normal: {$range->rangeText()}).";
    }
}
