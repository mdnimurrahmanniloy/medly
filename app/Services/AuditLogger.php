<?php

namespace App\Services;

use App\Models\AuditLog;

// One place that every feature calls to write an audit entry.
// Example: AuditLogger::record('document.uploaded', $member->id, $document->title);
class AuditLogger
{
    public static function record(string $action, ?int $familyMemberId = null, ?string $description = null): void
    {
        $log = new AuditLog([
            'user_id' => auth()->id(),
            'family_member_id' => $familyMemberId,
            'action' => $action,
            'description' => $description,
        ]);
        // Set by the app, so it always follows the timezone in config/app.php.
        $log->created_at = now();
        $log->save();
    }
}
