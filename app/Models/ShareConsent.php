<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// The owner's agreement to share the selected records in a session.
class ShareConsent extends Model
{
    protected $fillable = ['share_session_id', 'given_by_user_id', 'given_at'];

    protected $casts = [
        'given_at' => 'datetime',
    ];

    public function shareSession(): BelongsTo
    {
        return $this->belongsTo(ShareSession::class);
    }

    public function givenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'given_by_user_id');
    }
}
