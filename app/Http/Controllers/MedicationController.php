<?php

namespace App\Http\Controllers;

use App\Models\DrugClass;
use App\Models\FamilyMember;
use App\Models\Medication;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class MedicationController extends Controller
{
    public function index(Request $request)
    {
        $members = $this->members();

        $query = Medication::whereIn('family_member_id', $members->pluck('id'))
            ->with(['familyMember', 'drugClass']);

        if ($request->filled('family_member_id')) {
            $query->where('family_member_id', (int) $request->input('family_member_id'));
        }

        $medications = $query->orderByRaw('stopped_at is not null')->orderBy('name')->get();

        return view('medications.index', compact('medications', 'members'));
    }

    public function create()
    {
        return view('medications.create', [
            'members' => $this->editableMembers(),
            'drugClasses' => DrugClass::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $medication = Medication::create($data);
        AuditLogger::record('medication.added', $medication->family_member_id, $medication->name);

        return $this->backToList($medication, 'Medicine added.');
    }

    public function edit(Medication $medication)
    {
        $this->authorizeOwner($medication);

        return view('medications.edit', [
            'medication' => $medication,
            'members' => $this->editableMembers(),
            'drugClasses' => DrugClass::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Medication $medication)
    {
        $this->authorizeOwner($medication);
        $medication->update($this->validated($request));

        return $this->backToList($medication->fresh(), 'Medicine updated.');
    }

    // Stop a medicine today. It stays in the list as "Stopped".
    public function stop(Medication $medication)
    {
        $this->authorizeOwner($medication);
        $medication->update(['stopped_at' => now()->toDateString()]);
        AuditLogger::record('medication.stopped', $medication->family_member_id, $medication->name);

        return redirect()->route('medications.index')->with('status', 'Medicine stopped.');
    }

    public function destroy(Medication $medication)
    {
        $this->authorizeOwner($medication);
        $medication->delete();

        return redirect()->route('medications.index')->with('status', 'Medicine deleted.');
    }

    // Go back to the list, showing an allergy warning if there is one.
    private function backToList(Medication $medication, string $message)
    {
        $medication->load('familyMember.allergies');

        $redirect = redirect()->route('medications.index')->with('status', $message);

        if ($warning = $medication->allergyWarning()) {
            $redirect->with('warning', $warning);
        }

        return $redirect;
    }

    // Everyone this user may look at (for the list and its filter).
    private function members()
    {
        return FamilyMember::accessibleTo(auth()->user())->orderBy('name')->get();
    }

    // Everyone this user may add medicines for (for the forms).
    private function editableMembers()
    {
        return FamilyMember::editableBy(auth()->user())->orderBy('name')->get();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'family_member_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:100'],
            'dose' => ['nullable', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'prescriber' => ['nullable', 'string', 'max:100'],
            'drug_class_id' => ['nullable', 'integer', 'exists:drug_classes,id'],
        ]);

        $member = FamilyMember::findOrFail($data['family_member_id']);
        abort_unless($member->canEdit(auth()->user()), 403);

        return $data;
    }

    private function authorizeOwner(Medication $medication): void
    {
        abort_unless($medication->familyMember->canEdit(auth()->user()), 403);
    }
}
