<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Reminder;

// Creates an in-app alert for every dose that is due.
// Used by the scheduled command (everyone) and by the "Check now" button (one user).
// It is safe to run many times: each dose is announced once a day.
class DoseReminderService
{
    public static function sendDue(?int $userId = null): int
    {
        $query = Reminder::forActiveMedicines()->with('medication.familyMember');

        if ($userId !== null) {
            $query->whereHas('medication.familyMember', function ($member) use ($userId) {
                $member->where('user_id', $userId);
            });
        }

        $sent = 0;

        foreach ($query->get() as $reminder) {
            if (! $reminder->shouldNotifyNow()) {
                continue;
            }

            $medicine = $reminder->medication;
            $member = $medicine->familyMember;

            Notification::create([
                'user_id' => $member->user_id,
                'family_member_id' => $member->id,
                'type' => 'dose_due',
                'message' => "Time for {$member->name}'s {$medicine->name}"
                    . ($medicine->dose ? " ({$medicine->dose})" : '')
                    . " at {$reminder->timeText()}.",
            ]);

            $reminder->update(['last_notified_on' => today()]);
            $sent++;
        }

        return $sent;
    }
}
