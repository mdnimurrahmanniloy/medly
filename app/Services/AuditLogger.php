<?php

namespace App\Services;

use App\Models\AuditLog;

// One place that every feature calls to write an audit entry.
// Example: AuditLogger::record('document.uploaded', $member->id, $document->title);
class AuditLogger
{
    public static function record(string $action, ?int $familyMemberId = null, ?string $description = null): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'family_member_id' => $familyMemberId,
            'action' => $action,
            'description' => $description,
        ]);
    }
}
