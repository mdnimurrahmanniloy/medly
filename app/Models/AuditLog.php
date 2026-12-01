<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    // Entries are only ever added. There is no updated_at column.
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'family_member_id',
        'action',
        'description',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function familyMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class);
    }

    // Turn "document.uploaded" into "Document uploaded" for the page.
    public function actionLabel(): string
    {
        return ucfirst(str_replace('.', ' ', $this->action));
    }
}
