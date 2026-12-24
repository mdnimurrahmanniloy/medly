<?php

namespace App\Http\Controllers;

use App\Models\FamilyMember;
use App\Models\ShareConsent;
use App\Models\ShareSession;
use App\Services\AuditLogger;
use App\Services\QrCodeMaker;
use App\Services\ShareableRecords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShareSessionController extends Controller
{
    public function index()
    {
        $sessions = ShareSession::where('user_id', auth()->id())
            ->with('familyMember')
            ->withCount('records')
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
        abort_unless($member->isOwnedBy(auth()->user()), 403);

        [$label, $minutes] = ShareSession::DURATIONS[$data['duration']];

        $session = ShareSession::create([
            'family_member_id' => $member->id,
            'user_id' => auth()->id(),
            'token' => ShareSession::newToken(),
            'expires_at' => now()->addMinutes($minutes),
            'status' => 'active',
        ]);

        AuditLogger::record('share.created', $member->id, "Valid for {$label}");

        // Next step: choose what to share.
        return redirect()->route('sharing.records', $session)->with('status', 'Session created. Now choose which records to share.');
    }

    // The link and the QR code for one session.
    public function show(ShareSession $shareSession)
    {
        $this->authorizeOwner($shareSession);

        return view('sharing.show', [
            'session' => $shareSession->load('familyMember'),
            'link' => $shareSession->link(),
            'qr' => QrCodeMaker::svg($shareSession->link()),
            'counts' => $shareSession->records()->get()->groupBy('record_type')->map->count(),
            'hasConsent' => $shareSession->hasConsent(),
        ]);
    }

    // F12: the page where the owner ticks which records to share.
    public function records(ShareSession $shareSession)
    {
        $this->authorizeOwner($shareSession);

        if (! $shareSession->isActive()) {
            return redirect()->route('sharing.show', $shareSession)
                ->with('error', 'This session is no longer active, so its records cannot be changed.');
        }

        $member = $shareSession->familyMember;

        return view('sharing.records', [
            'session' => $shareSession,
            'member' => $member,
            'available' => ShareableRecords::available($member),
            'selected' => $shareSession->records()->get()->groupBy('record_type')->map->pluck('record_id'),
            'hasConsent' => $shareSession->hasConsent(),
        ]);
    }

    // F12: save the chosen records and the owner's consent.
    public function saveRecords(Request $request, ShareSession $shareSession)
    {
        $this->authorizeOwner($shareSession);

        if (! $shareSession->isActive()) {
            return redirect()->route('sharing.show', $shareSession)
                ->with('error', 'This session is no longer active, so its records cannot be changed.');
        }

        $request->validate([
            'records' => ['nullable', 'array'],
            'records.*' => ['nullable', 'array'],
            'records.*.*' => ['integer'],
        ]);

        $member = $shareSession->familyMember;

        // Only ids that really belong to this person are kept.
        $chosen = [];
        foreach (array_keys(ShareableRecords::TYPES) as $type) {
            $chosen[$type] = ShareableRecords::validIds($member, $type, (array) data_get($request->input('records'), $type, []));
        }

        $total = array_sum(array_map('count', $chosen));

        if ($total > 0 && ! $request->boolean('consent')) {
            throw ValidationException::withMessages([
                'consent' => 'Please confirm that you agree to share the selected records.',
            ]);
        }

        DB::transaction(function () use ($shareSession, $chosen, $total) {
            $shareSession->records()->delete();

            foreach ($chosen as $type => $ids) {
                foreach ($ids as $id) {
                    $shareSession->records()->create(['record_type' => $type, 'record_id' => $id]);
                }
            }

            if ($total > 0) {
                ShareConsent::updateOrCreate(
                    ['share_session_id' => $shareSession->id],
                    ['given_by_user_id' => auth()->id(), 'given_at' => now()]
                );
            } else {
                ShareConsent::where('share_session_id', $shareSession->id)->delete();
            }
        });

        AuditLogger::record('share.records_updated', $member->id, "{$total} record(s) shared");

        return redirect()->route('sharing.show', $shareSession)->with(
            'status',
            $total > 0 ? "{$total} record(s) will be visible to a verified doctor who opens the link." : 'No records are shared. A doctor opening the link will see nothing.'
        );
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

    // Sharing is for the owner only, not for caregivers.
    private function members()
    {
        return FamilyMember::where('user_id', auth()->id())->orderBy('name')->get();
    }

    private function authorizeOwner(ShareSession $shareSession): void
    {
        abort_unless(
            $shareSession->user_id === auth()->id() && $shareSession->familyMember->isOwnedBy(auth()->user()),
            403
        );
    }
}
