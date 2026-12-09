<?php

namespace App\Http\Controllers;

use App\Models\FamilyMember;
use App\Models\ShareSession;
use App\Services\AuditLogger;
use App\Services\QrCodeMaker;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShareSessionController extends Controller
{
    public function index()
    {
        $sessions = ShareSession::where('user_id', auth()->id())
            ->with('familyMember')
            ->latest()
            ->get();

        return view('sharing.index', compact('sessions'));
    }

    public function create()
    {
        return view('sharing.create', [
            'members' => $this->members(),
            'durations' => ShareSession::DURATIONS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'family_member_id' => ['required', 'integer'],
            'duration' => ['required', Rule::in(array_keys(ShareSession::DURATIONS))],
        ]);

        $member = FamilyMember::findOrFail($data['family_member_id']);
        abort_unless($member->isAccessibleBy(auth()->user()), 403);

        [$label, $minutes] = ShareSession::DURATIONS[$data['duration']];

        $session = ShareSession::create([
            'family_member_id' => $member->id,
            'user_id' => auth()->id(),
            'token' => ShareSession::newToken(),
            'expires_at' => now()->addMinutes($minutes),
            'status' => 'active',
        ]);

        AuditLogger::record('share.created', $member->id, "Valid for {$label}");

        return redirect()->route('sharing.show', $session)->with('status', 'Sharing session created.');
    }

    // The link and the QR code for one session.
    public function show(ShareSession $shareSession)
    {
        $this->authorizeOwner($shareSession);

        return view('sharing.show', [
            'session' => $shareSession->load('familyMember'),
            'link' => $shareSession->link(),
            'qr' => QrCodeMaker::svg($shareSession->link()),
        ]);
    }

    // Stop a session before it expires.
    public function revoke(ShareSession $shareSession)
    {
        $this->authorizeOwner($shareSession);

        if ($shareSession->isRevoked()) {
            return redirect()->route('sharing.index')->with('status', 'This session was already revoked.');
        }

        $shareSession->update(['status' => 'revoked', 'revoked_at' => now()]);
        AuditLogger::record('share.revoked', $shareSession->family_member_id, 'Session revoked');

        return redirect()->route('sharing.index')->with('status', 'Session revoked. The link no longer works.');
    }

    private function members()
    {
        return FamilyMember::where('user_id', auth()->id())->orderBy('name')->get();
    }

    private function authorizeOwner(ShareSession $shareSession): void
    {
        abort_unless(
            $shareSession->user_id === auth()->id() && $shareSession->familyMember->isAccessibleBy(auth()->user()),
            403
        );
    }
}
