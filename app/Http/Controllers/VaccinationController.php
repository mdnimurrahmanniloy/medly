<?php

namespace App\Http\Controllers;

use App\Models\FamilyMember;
use App\Models\VaccinationRecord;
use App\Models\Vaccine;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class VaccinationController extends Controller
{
    // The vaccine schedule for one family member, with a status per dose.
    public function index(Request $request)
    {
        $members = $this->members();

        $selectedId = $request->integer('family_member_id') ?: optional($members->first())->id;
        $member = $selectedId ? $members->firstWhere('id', $selectedId) : null;

        $rows = collect();
        $summary = ['given' => 0, 'overdue' => 0, 'due' => 0, 'upcoming' => 0];

        if ($member) {
            $age = $member->ageInWeeks();
            $records = VaccinationRecord::where('family_member_id', $member->id)->get()->keyBy('vaccine_id');

            $rows = Vaccine::orderBy('due_age_weeks')->orderBy('name')->get()->map(function ($vaccine) use ($records, $age) {
                $record = $records->get($vaccine->id);

                return (object) [
                    'vaccine' => $vaccine,
                    'record' => $record,
                    'status' => $vaccine->statusFor($age, $record !== null),
                ];
            });

            foreach ($rows as $row) {
                $summary[$row->status]++;
            }
        }

        return view('vaccinations.index', compact('members', 'member', 'rows', 'summary'));
    }

    // Mark a dose as given.
    public function store(Request $request)
    {
        $member = FamilyMember::findOrFail($request->input('family_member_id'));
        abort_unless($member->isAccessibleBy(auth()->user()), 403);

        $data = $request->validate([
            'family_member_id' => ['required', 'integer'],
            'vaccine_id' => ['required', 'integer', 'exists:vaccines,id'],
            'date_given' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:' . $member->date_of_birth->toDateString()],
            'notes' => ['nullable', 'string', 'max:200'],
        ]);

        $vaccine = Vaccine::findOrFail($data['vaccine_id']);

        // One record per person and dose, so saving twice just updates it.
        VaccinationRecord::updateOrCreate(
            ['family_member_id' => $member->id, 'vaccine_id' => $vaccine->id],
            ['date_given' => $data['date_given'], 'notes' => $data['notes'] ?? null]
        );

        AuditLogger::record('vaccination.given', $member->id, $vaccine->name);

        return redirect()->route('vaccinations.index', ['family_member_id' => $member->id])
            ->with('status', $vaccine->name . ' marked as given.');
    }

    // Undo a recorded dose.
    public function destroy(VaccinationRecord $vaccinationRecord)
    {
        $member = $vaccinationRecord->familyMember;
        abort_unless($member->isAccessibleBy(auth()->user()), 403);

        $name = $vaccinationRecord->vaccine->name;
        $vaccinationRecord->delete();

        AuditLogger::record('vaccination.removed', $member->id, $name);

        return redirect()->route('vaccinations.index', ['family_member_id' => $member->id])
            ->with('status', $name . ' is no longer marked as given.');
    }

    private function members()
    {
        return FamilyMember::where('user_id', auth()->id())->orderBy('name')->get();
    }
}
