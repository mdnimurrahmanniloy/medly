<?php

namespace App\Http\Controllers;

use App\Models\DoctorProfile;
use App\Models\MedicalDocument;
use App\Models\ShareSession;
use App\Services\AuditLogger;
use App\Services\ShareableRecords;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Storage;

// F13 Doctor Access Portal: a verified doctor sees ONLY the records the owner chose.
class PortalController extends Controller
{
    public function open(string $token)
    {
        $session = $this->authorizedSession($token);
        $member = $session->familyMember;
        $hasConsent = $session->hasConsent();

        // Every time a doctor looks, it is written to the owner's activity log.
        AuditLogger::record('share.viewed', $member->id, 'Viewed by Dr ' . auth()->user()->name);

        return view('sharing.portal', [
            'session' => $session,
            'member' => $member,
            'token' => $token,
            'hasConsent' => $hasConsent,
            // Without consent nothing is shown, even if records were ticked.
            'records' => $hasConsent ? ShareableRecords::forSession($session) : [],
            'secondsLeft' => max(0, $session->expires_at->timestamp - now()->timestamp),
        ]);
    }

    // A shared file, only if it is part of this session.
    public function document(string $token, MedicalDocument $document)
    {
        $session = $this->authorizedSession($token);

        abort_unless(
            $session->hasConsent()
                && $document->family_member_id === $session->family_member_id
                && $session->includesRecord('document', $document->id),
            404
        );
        abort_unless(Storage::exists($document->file_path), 404);

        AuditLogger::record('share.document_viewed', $session->family_member_id, $document->title . ' opened by Dr ' . auth()->user()->name);

        return Storage::response($document->file_path, $document->original_name);
    }

    // The rules for who may enter, checked on EVERY request.
    private function authorizedSession(string $token): ShareSession
    {
        $session = ShareSession::where('token', $token)->first();
        $user = auth()->user();

        if (! $session) {
            $this->deny('unknown', 404);
        }

        if ($user->role !== 'doctor') {
            $this->deny('doctor_only', 403);
        }

        $profile = DoctorProfile::where('user_id', $user->id)->first();
        if (! $profile || $profile->status !== 'approved') {
            $this->deny('not_verified', 403);
        }

        if ($session->isRevoked()) {
            $this->deny('revoked', 410);
        }

        if ($session->isExpired()) {
            $this->deny('expired', 410);
        }

        return $session;
    }

    private function deny(string $reason, int $status): never
    {
        throw new HttpResponseException(response()->view('sharing.denied', ['reason' => $reason], $status));
    }
}
