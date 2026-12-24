<?php

namespace App\Http\Controllers;

use App\Models\FamilyMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FamilyMemberController extends Controller
{
    public function index()
    {
        $members = FamilyMember::where('user_id', auth()->id())
            ->orderBy('name')
            ->get();

        // Family members that other people shared with me (as a caregiver).
        $shared = FamilyMember::sharedWith(auth()->user())
            ->with(['user', 'caregiverAccesses' => function ($query) {
                $query->where('user_id', auth()->id());
            }])
            ->orderBy('name')
            ->get();

        return view('family.index', compact('members', 'shared'));
    }

    public function create()
    {
        return view('family.create');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['user_id'] = auth()->id();

        FamilyMember::create($data);

        return redirect()->route('family.index')->with('status', 'Family member added.');
    }

    public function show(FamilyMember $family)
    {
        $this->authorizeView($family);
        $family->load(['healthProfile', 'allergies', 'conditions']);
        $family->loadCount(['visits', 'appointments', 'medications', 'medicalDocuments', 'measurements', 'vaccinationRecords']);

        return view('family.show', ['member' => $family]);
    }

    public function edit(FamilyMember $family)
    {
        $this->authorizeOwner($family);

        return view('family.edit', ['member' => $family]);
    }

    public function update(Request $request, FamilyMember $family)
    {
        $this->authorizeOwner($family);
        $family->update($this->validated($request));

        return redirect()->route('family.index')->with('status', 'Family member updated.');
    }

    public function destroy(FamilyMember $family)
    {
        $this->authorizeOwner($family);

        // The database removes the member's records. Their uploaded files
        // are not in the database, so delete that folder as well.
        Storage::deleteDirectory('documents/' . $family->id);

        $family->delete();

        return redirect()->route('family.index')->with('status', 'Family member removed.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'relationship' => ['required', 'string', 'max:50'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:today'],
        ]);
    }

    // Looking at a member is allowed for the owner and for caregivers.
    private function authorizeView(FamilyMember $member): void
    {
        abort_unless($member->isAccessibleBy(auth()->user()), 403);
    }

    // Changing or deleting the member itself is for the owner only.
    private function authorizeOwner(FamilyMember $member): void
    {
        abort_unless($member->isOwnedBy(auth()->user()), 403);
    }
}
