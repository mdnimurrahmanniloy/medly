<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalDocument extends Model
{
    // The kinds of document a user can pick from.
    public const TYPES = ['Prescription', 'Test report', 'Discharge summary', 'Other'];

    protected $fillable = [
        'family_member_id',
        'title',
        'type',
        'document_date',
        'file_path',
        'original_name',
        'mime_type',
        'size',
        'file_hash',
    ];

    protected $casts = [
        'document_date' => 'date',
    ];

    public function familyMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class);
    }

    // File size in a readable form, for example "1.2 MB".
    public function readableSize(): string
    {
        if ($this->size >= 1048576) {
            return number_format($this->size / 1048576, 1) . ' MB';
        }

        return number_format(max($this->size, 1) / 1024, 0) . ' KB';
    }
}
