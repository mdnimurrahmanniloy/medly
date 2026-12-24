<?php

namespace App\Http\Controllers;

use App\Models\FamilyMember;
use App\Models\Visit;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class VisitController extends Controller
{
    public function index()
    {
        $visits = Visit::whereHas('familyMember', function ($query) {
            $query->accessibleTo(auth()->user());
        })
            ->with('familyMember')
            ->withCount(['testRequests as pending_tests_count' => function ($query) {
                $query->where('status', 'pending');
            }])
            ->orderByDesc('visit_date')
            ->get();

        return view('visits.index', compact('visits'));
    }

    public function create()
    {
        return view('visits.create', ['members' => $this->members()]);
    }

    public function store(Request $request)
    {
        Visit::create($this->validated($request));

        return redirect()->route('visits.index')->with('status', 'Visit saved.');
    }

    public function edit(Visit $visit)
    {
        $this->authorizeOwner($visit);

        return view('visits.edit', [
            'visit' => $visit,
            'members' => $this->members(),
        ]);
    }

    public function update(Request $request, Visit $visit)
    {
        $this->authorizeOwner($visit);
        $visit->update($this->validated($request));

        return redirect()->route('visits.index')->with('status', 'Visit updated.');
    }

    public function destroy(Visit $visit)
    {
        $this->authorizeOwner($visit);
        $visit->delete();

        return redirect()->route('visits.index')->with('status', 'Visit deleted.');
    }

    // F7 rule: a visit can only be closed when every test is received or dismissed.
    public function close(Visit $visit)
    {
        $this->authorizeOwner($visit);

        if ($visit->isClosed()) {
            return redirect()->route('visits.index')->with('status', 'This visit is already closed.');
        }

        if (! $visit->canBeClosed()) {
            return redirect()->route('visits.index')
                ->with('error', 'This visit cannot be closed yet. Tests still waiting for a report: ' . $visit->pendingTestNames() . '.');
        }

        $visit->update(['status' => 'closed', 'closed_at' => now()]);
        AuditLogger::record('visit.closed', $visit->family_member_id, $visit->doctor_name);

        return redirect()->route('visits.index')->with('status', 'Visit closed.');
    }

    public function reopen(Visit $visit)
    {
        $this->authorizeOwner($visit);

        $visit->update(['status' => 'open', 'closed_at' => null]);
        AuditLogger::record('visit.reopened', $visit->family_member_id, $visit->doctor_name);

        return redirect()->route('visits.index')->with('status', 'Visit reopened.');
    }

    // The family members this user may add visits for (owner, or a caregiver with edit rights).
    private function members()
    {
        return FamilyMember::editableBy(auth()->user())->orderBy('name')->get();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'family_member_id' => ['required', 'integer'],
            'doctor_name' => ['required', 'string', 'max:100'],
            'visit_date' => ['required', 'date', 'before_or_equal:today'],
            'diagnosis' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        // The chosen member must belong to this user.
        abort_unless($this->members()->contains('id', $data['family_member_id']), 403);

        return $data;
    }

    private function authorizeOwner(Visit $visit): void
    {
        abort_unless($visit->familyMember->canEdit(auth()->user()), 403);
    }
}
