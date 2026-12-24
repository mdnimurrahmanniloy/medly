<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// One record (a document, a visit, ...) that the owner chose to share in a session.
class ShareSessionRecord extends Model
{
    protected $fillable = ['share_session_id', 'record_type', 'record_id'];

    public function shareSession(): BelongsTo
    {
        return $this->belongsTo(ShareSession::class);
    }
}
